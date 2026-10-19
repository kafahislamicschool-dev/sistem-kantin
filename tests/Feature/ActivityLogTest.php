<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\Student;
use App\Models\Topup;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\Schema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function kelas(): \App\Models\SchoolClass
    {
        return \App\Models\SchoolClass::create([
            'name' => 'Kelas ' . uniqid(),
            'daily_limit_regular' => 100000,
            'daily_limit_free_day' => 100000,
        ]);
    }

    private function siswa(?User $ortu = null, float $saldo = 0): Student
    {
        $s = Student::create([
            'class_id' => $this->kelas()->id,
            'name' => 'Siswa ' . uniqid(),
            'nis' => 'NIS-' . uniqid(),
            'date_of_birth' => '2015-05-10',
            'user_id' => $ortu?->id,
        ]);

        $s->wallet_balance = $saldo;
        $s->save();

        return $s->refresh();
    }

    private function produk(string $nama = 'Aqua'): Product
    {
        return Product::create([
            'sku' => 'SKU-' . uniqid(),
            'name' => $nama,
            'price_capital' => 2000,
            'price_sell' => 3000,
            'stock' => 10,
        ]);
    }

    public function test_admin_bisa_melihat_halaman_tracking_log(): void
    {
        $this->actingAs($this->admin())
            ->get(route('activity-logs.index'))
            ->assertOk()
            ->assertSee('Tracking Log');
    }

    public function test_kasir_tidak_bisa_membuka_tracking_log(): void
    {
        $kasir = User::factory()->create(['role' => 'kasir']);

        $this->actingAs($kasir)
            ->get(route('activity-logs.index'))
            ->assertRedirect(route('pos.index'));
    }

    public function test_tamu_ditolak(): void
    {
        $this->get(route('activity-logs.index'))->assertRedirect(route('login'));
    }

    public function test_topup_manual_tercatat_penuh_dengan_pelaku_dan_saldo(): void
    {
        $admin = $this->admin();
        $student = $this->siswa();

        $this->actingAs($admin)
            ->post(route('students.topup', $student), ['amount' => 50000])
            ->assertRedirect();

        $log = ActivityLog::where('event', 'topup_manual')->firstOrFail();

        $this->assertSame($admin->id, $log->actor_id);
        $this->assertSame('admin', $log->actor_role);
        $this->assertEquals(50000, (float) $log->amount);
        $this->assertEquals(0, (float) $log->balance_before);
        $this->assertEquals(50000, (float) $log->balance_after);
        $this->assertSame($student->id, (int) $log->subject_id);
        $this->assertSame('Student', $log->subject_type);
    }

    public function test_topup_besar_ke_siswa_milik_sendiri_ditandai_perlu_ditinjau(): void
    {
        $admin = $this->admin();
        $student = $this->siswa($admin);

        $this->actingAs($admin)->post(route('students.topup', $student), ['amount' => 500000]);

        $log = ActivityLog::where('event', 'topup_manual')->firstOrFail();

        $this->assertTrue($log->flag_self_family);
        $this->assertTrue($log->flag_large_amount);
        $this->assertTrue($log->flag_needs_review);
    }

    public function test_topup_kecil_ke_siswa_lain_tidak_ditandai(): void
    {
        $admin = $this->admin();
        $student = $this->siswa();

        $this->actingAs($admin)->post(route('students.topup', $student), ['amount' => 20000]);

        $log = ActivityLog::where('event', 'topup_manual')->firstOrFail();

        $this->assertFalse($log->flag_self_family);
        $this->assertFalse($log->flag_needs_review);
    }

    public function test_observer_mencatat_update_produk(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $product = $this->produk('Aqua');
        $product->update(['name' => 'Aqua 600ml']);

        $log = ActivityLog::where('event', 'update')->where('subject_type', 'Product')->latest('id')->firstOrFail();

        $this->assertSame($admin->id, $log->actor_id);
        $this->assertSame('Aqua', $log->changes['before']['name']);
        $this->assertSame('Aqua 600ml', $log->changes['after']['name']);
    }

    public function test_observer_mencatat_hapus_produk(): void
    {
        $this->actingAs($this->admin());

        $product = $this->produk('Roti');
        $product->delete();

        $this->assertDatabaseHas('activity_logs', [
            'event' => 'delete',
            'subject_type' => 'Product',
            'subject_id' => $product->id,
        ]);
    }

    public function test_kolom_sensitif_tidak_pernah_disimpan_nilainya(): void
    {
        $this->actingAs($this->admin());

        $user = User::factory()->create(['role' => 'kasir']);
        $user->update(['password' => bcrypt('rahasia-baru')]);

        $logs = ActivityLog::where('subject_type', 'User')->where('event', 'update')->get();

        foreach ($logs as $log) {
            $json = json_encode($log->changes);
            $this->assertStringNotContainsString('rahasia-baru', $json);
            $this->assertStringNotContainsString('$2y$', $json);
        }
    }

    public function test_logger_tidak_melempar_exception_saat_penulisan_gagal(): void
    {
        // Logging tidak boleh menggagalkan aksi bisnis: bila tabel hilang,
        // record() mengembalikan null, bukan melempar exception.
        Schema::drop('activity_logs');

        $this->assertNull(ActivityLogger::record('update', null, ['description' => 'uji gagal']));

        // pulihkan agar RefreshDatabase bisa membersihkan
        $this->artisan('migrate')->run();
    }

    public function test_export_csv_menghasilkan_header_dan_baris(): void
    {
        $admin = $this->admin();
        $student = $this->siswa();
        $this->actingAs($admin)->post(route('students.topup', $student), ['amount' => 75000]);

        $response = $this->actingAs($admin)->get(route('activity-logs.export'));

        $response->assertOk();
        $body = $response->streamedContent();

        $this->assertStringContainsString('Waktu,Pelaku,Role,Event', $body);
        $this->assertStringContainsString('Top Up Manual', $body);
        $this->assertStringContainsString('75000.00', $body);
    }

    public function test_export_menolak_rentang_lebih_dari_92_hari(): void
    {
        $this->actingAs($this->admin())
            ->get(route('activity-logs.export', ['from' => now()->subYear()->toDateString(), 'to' => now()->toDateString()]))
            ->assertStatus(422);
    }

    public function test_approve_topup_tercatat_sebagai_topup_approve(): void
    {
        $admin = $this->admin();
        $student = $this->siswa();
        $topup = Topup::create([
            'order_id' => 'PT' . now()->format('ymdHis') . '-ABCDE',
            'student_id' => $student->id,
            'parent_id' => $admin->id,
            'amount' => 100000,
            'payment_method' => Topup::MANUAL_METHOD,
            'status' => Topup::STATUS_PENDING,
        ]);

        $this->actingAs($admin)->post(route('topups.approve', $topup))->assertRedirect();

        $log = ActivityLog::whereIn('event', ['topup_approve', 'topup_reject'])->latest('id')->firstOrFail();

        $this->assertSame('topup_approve', $log->event);
        $this->assertSame($admin->id, $log->actor_id);
        $this->assertEquals(100000, (float) $log->amount);
        $this->assertSame($topup->order_id, $log->reference);
    }
}
