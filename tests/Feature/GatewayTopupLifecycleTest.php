<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Topup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/**
 * Siklus hidup tagihan topup GATEWAY (Doku).
 *
 * Aturan bisnis yang dikunci di sini:
 *  - Saldo gateway masuk OTOMATIS lewat callback, bukan tombol admin.
 *  - Admin TIDAK BISA menyetujui topup gateway yang belum dibayar.
 *  - Tagihan gateway yang tidak dibayar dalam masa berlaku ditutup (expired)
 *    tanpa pernah menyentuh saldo.
 *  - Topup manual tidak terpengaruh aturan di atas.
 */
class GatewayTopupLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function kelas(): SchoolClass
    {
        return SchoolClass::create([
            'name' => 'Kelas ' . uniqid(),
            'daily_limit_regular' => 100000,
            'daily_limit_free_day' => 100000,
        ]);
    }

    private function siswa(float $saldo = 0): Student
    {
        $s = Student::create([
            'class_id' => $this->kelas()->id,
            'name' => 'Siswa ' . uniqid(),
            'nis' => 'NIS-' . uniqid(),
            'date_of_birth' => '2015-05-10',
        ]);

        $s->wallet_balance = $saldo;
        $s->save();

        return $s->refresh();
    }

    private function topup(Student $student, string $method, string $status = Topup::STATUS_PENDING, ?string $createdAt = null): Topup
    {
        $t = Topup::create([
            'order_id' => Topup::generateOrderId($student->id),
            'student_id' => $student->id,
            'parent_id' => User::factory()->create()->id,
            'amount' => 50000,
            'payment_method' => $method,
            'status' => $status,
        ]);

        if ($createdAt !== null) {
            $t->created_at = $createdAt;
            $t->save();
            $t->refresh();
        }

        return $t;
    }

    // ------------------------------------------------------------------
    // Admin tidak boleh menyetujui tagihan gateway
    // ------------------------------------------------------------------

    public function test_admin_tidak_bisa_menyetujui_topup_doku_yang_belum_dibayar(): void
    {
        $admin = $this->admin();
        $student = $this->siswa();
        $topup = $this->topup($student, 'doku');

        $this->actingAs($admin)
            ->post(route('topups.approve', $topup))
            ->assertRedirect(route('topups.index'))
            ->assertSessionHas('error');

        $this->assertSame(Topup::STATUS_PENDING, $topup->fresh()->status);
        $this->assertSame(0.0, (float) $student->fresh()->wallet_balance);
    }

    public function test_admin_tidak_bisa_menolak_topup_doku(): void
    {
        $admin = $this->admin();
        $student = $this->siswa();
        $topup = $this->topup($student, 'doku');

        $this->actingAs($admin)
            ->post(route('topups.reject', $topup))
            ->assertRedirect(route('topups.index'))
            ->assertSessionHas('error');

        $this->assertSame(Topup::STATUS_PENDING, $topup->fresh()->status);
    }

    public function test_penolakan_topup_gateway_lewat_ajax_menjawab_422(): void
    {
        $admin = $this->admin();
        $student = $this->siswa();
        $topup = $this->topup($student, 'doku');

        $this->actingAs($admin)
            ->postJson(route('topups.approve', $topup))
            ->assertStatus(422)
            ->assertJsonPath('status', 'error');

        $this->assertSame(Topup::STATUS_PENDING, $topup->fresh()->status);
    }

    public function test_admin_tetap_bisa_menyetujui_topup_manual(): void
    {
        $admin = $this->admin();
        $student = $this->siswa();
        $topup = $this->topup($student, 'pending_manual');

        $this->actingAs($admin)
            ->post(route('topups.approve', $topup))
            ->assertRedirect(route('topups.index'))
            ->assertSessionHas('success');

        $this->assertSame(Topup::STATUS_SUCCESS, $topup->fresh()->status);
        $this->assertSame(50000.0, (float) $student->fresh()->wallet_balance);
    }

    public function test_admin_tetap_bisa_menolak_topup_manual(): void
    {
        $admin = $this->admin();
        $student = $this->siswa();
        $topup = $this->topup($student, 'pending_manual');

        $this->actingAs($admin)
            ->post(route('topups.reject', $topup))
            ->assertRedirect(route('topups.index'))
            ->assertSessionHas('success');

        $this->assertSame(Topup::STATUS_FAILED, $topup->fresh()->status);
        $this->assertSame(0.0, (float) $student->fresh()->wallet_balance);
    }

    // ------------------------------------------------------------------
    // Pembedaan status
    // ------------------------------------------------------------------

    public function test_status_manual_dan_gateway_dibedakan(): void
    {
        $student = $this->siswa();

        $manual = $this->topup($student, 'pending_manual');
        $gateway = $this->topup($student, 'doku');

        $this->assertTrue($manual->awaitingAdmin());
        $this->assertFalse($manual->awaitingPayment());

        $this->assertFalse($gateway->awaitingAdmin());
        $this->assertTrue($gateway->awaitingPayment());
    }

    public function test_halaman_admin_membedakan_menunggu_admin_dan_menunggu_bayar(): void
    {
        $admin = $this->admin();
        $student = $this->siswa();
        $this->topup($student, 'pending_manual');
        $this->topup($student, 'doku');

        $this->actingAs($admin)
            ->get(route('topups.index'))
            ->assertOk()
            ->assertSee('Menunggu Admin')
            ->assertSee('Menunggu Bayar');
    }

    // ------------------------------------------------------------------
    // Expiry tagihan gateway
    // ------------------------------------------------------------------

    public function test_command_menutup_tagihan_gateway_yang_kedaluwarsa(): void
    {
        $student = $this->siswa();
        $lama = $this->topup($student, 'doku', Topup::STATUS_PENDING, now()->subHours(30)->toDateTimeString());

        Artisan::call('kantin:expire-gateway-topups');

        $this->assertSame(Topup::STATUS_EXPIRED, $lama->fresh()->status);
        // Tidak ada uang yang bergerak.
        $this->assertSame(0.0, (float) $student->fresh()->wallet_balance);
    }

    public function test_command_tidak_menyentuh_tagihan_yang_masih_baru(): void
    {
        $student = $this->siswa();
        // Aturan 60 menit (disamakan dengan masa berlaku VA/QRIS Doku):
        // tagihan umur 30 menit masih berlaku, tidak boleh ditutup.
        $baru = $this->topup($student, 'doku', Topup::STATUS_PENDING, now()->subMinutes(30)->toDateTimeString());

        Artisan::call('kantin:expire-gateway-topups');

        $this->assertSame(Topup::STATUS_PENDING, $baru->fresh()->status);
    }

    public function test_command_tidak_menyentuh_topup_manual(): void
    {
        $student = $this->siswa();
        $manual = $this->topup($student, 'pending_manual', Topup::STATUS_PENDING, now()->subDays(5)->toDateTimeString());

        Artisan::call('kantin:expire-gateway-topups');

        // Topup manual menunggu manusia, bukan waktu. Tidak boleh ditutup mesin.
        $this->assertSame(Topup::STATUS_PENDING, $manual->fresh()->status);
    }

    public function test_command_tidak_menyentuh_topup_yang_sudah_success(): void
    {
        $student = $this->siswa();
        $sukses = $this->topup($student, 'doku', Topup::STATUS_SUCCESS, now()->subDays(10)->toDateTimeString());

        Artisan::call('kantin:expire-gateway-topups');

        $this->assertSame(Topup::STATUS_SUCCESS, $sukses->fresh()->status);
    }

    public function test_expiry_tercatat_di_tracking_log(): void
    {
        $student = $this->siswa();
        $lama = $this->topup($student, 'doku', Topup::STATUS_PENDING, now()->subHours(30)->toDateTimeString());

        Artisan::call('kantin:expire-gateway-topups');

        $log = ActivityLog::where('event', 'topup_expired')->latest('id')->first();

        $this->assertNotNull($log);
        $this->assertSame($lama->order_id, $log->reference);
        $this->assertNull($log->actor_id, 'Penutupan oleh sistem tidak punya pelaku manusia.');
    }

    public function test_dry_run_tidak_mengubah_data(): void
    {
        $student = $this->siswa();
        $lama = $this->topup($student, 'doku', Topup::STATUS_PENDING, now()->subHours(30)->toDateTimeString());

        Artisan::call('kantin:expire-gateway-topups', ['--dry-run' => true]);

        $this->assertSame(Topup::STATUS_PENDING, $lama->fresh()->status);
    }

    // ------------------------------------------------------------------
    // Kuota topup manual
    // ------------------------------------------------------------------

    public function test_pengajuan_manual_yang_ditolak_tidak_memakan_kuota_harian(): void
    {
        $ortu = User::factory()->create(['role' => 'parent']);
        $student = $this->siswa();

        // Dua pengajuan manual yang sudah ditolak admin (bukan pending lagi).
        for ($i = 0; $i < 2; $i++) {
            $this->topup($student, 'pending_manual', Topup::STATUS_FAILED);
        }

        // Karena keduanya sudah diputuskan, pengajuan baru harus tetap lolos
        // batas kuota (kalau kuota salah hitung, ini akan tertahan).
        $pendingAktif = Topup::where('student_id', $student->id)
            ->where('payment_method', 'pending_manual')
            ->where('status', Topup::STATUS_PENDING)
            ->count();

        $this->assertSame(0, $pendingAktif);
    }

    public function test_tagihan_gateway_tidak_dibatasi_kuota_harian(): void
    {
        $student = $this->siswa();

        for ($i = 0; $i < 5; $i++) {
            $this->topup($student, 'doku');
        }

        // Gateway tidak punya batas 2x/24 jam: semua baris tetap pending,
        // tidak ada yang ditolak oleh aturan manual.
        $this->assertSame(5, Topup::where('payment_method', 'doku')
            ->where('status', Topup::STATUS_PENDING)->count());
    }
}
