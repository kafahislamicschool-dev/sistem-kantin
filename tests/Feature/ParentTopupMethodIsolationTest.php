<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Topup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * ISOLASI TOPUP PORTAL ORANG TUA.
 *
 * Tiga aturan bisnis yang dikunci di sini:
 *
 *  1. KUNCI PER-METODE — tagihan gateway hanya mengunci DIRINYA SENDIRI.
 *     Tagihan gateway menggantung TIDAK boleh memblokir topup Manual.
 *     Manual adalah jalur terakhir saat ortu salah input di gateway.
 *
 *  2. BATAS MANUAL — maksimal N (default 3) pengajuan manual per 24 jam.
 *     Hanya pengajuan yang masih PENDING yang dihitung.
 *
 *  3. ISOLASI PER ORTU — anomali satu orang tua (tagihan menggantung,
 *     batas spam tercapai) TIDAK BOLEH merambat ke orang tua lain, ke siswa
 *     lain, maupun ke anak lain dari ortu yang sama.
 */
class ParentTopupMethodIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Test TIDAK boleh menyentuh API Doku sungguhan. Kredensial dummy hanya
        // dipakai agar jalur gateway dianggap tersedia; semua HTTP di-fake.
        config([
            'kantin.doku.client_id' => 'test-client',
            'kantin.doku.secret_key' => 'test-secret',
        ]);

        Http::fake([
            '*/checkout/v1/payment' => Http::response([
                'response' => [
                    'order' => ['invoice_number' => 'INV-TEST'],
                    'payment' => ['url' => 'https://staging.doku.com/checkout-link-v2/test'],
                    'payment_gateway' => ['payment_channel' => 'VA'],
                ],
            ], 200),
        ]);
    }

    private function ortuDenganAnak(): array
    {
        $kelas = SchoolClass::create([
            'name' => 'Kelas ' . uniqid(),
            'daily_limit_regular' => 100000,
            'daily_limit_free_day' => 100000,
        ]);

        $ortu = User::factory()->create([
            'role' => 'parent',
            'is_portal_account' => true,
            'email' => null,
        ]);

        $siswa = Student::create([
            'class_id' => $kelas->id,
            'user_id' => $ortu->id,
            'name' => 'Anak ' . uniqid(),
            'nis' => 'NIS-' . uniqid(),
            'date_of_birth' => '2015-05-10',
            'phone' => '081234567890',
        ]);

        return [$ortu, $siswa];
    }

    private function topup(Student $siswa, User $ortu, string $method, string $status = Topup::STATUS_PENDING): Topup
    {
        return Topup::create([
            'order_id' => Topup::generateOrderId($siswa->id),
            'student_id' => $siswa->id,
            'parent_id' => $ortu->id,
            'amount' => 50000,
            'payment_method' => $method,
            'status' => $status,
        ]);
    }

    // -----------------------------------------------------------------------
    // 1. KUNCI PER-METODE
    // -----------------------------------------------------------------------

    public function test_tagihan_doku_menggantung_tidak_memblokir_topup_manual(): void
    {
        [$ortu, $siswa] = $this->ortuDenganAnak();
        $this->topup($siswa, $ortu, 'doku');

        $response = $this->actingAs($ortu)->post(route('parent.topup.submit', $siswa), [
            'amount' => 50000,
            'method' => 'pending_manual',
        ]);

        // Manual harus tetap dibuat (redirect ke halaman konfirmasi), bukan ditolak.
        $response->assertRedirect();
        $response->assertSessionMissing('error');

        $this->assertDatabaseHas('topups', [
            'student_id' => $siswa->id,
            'payment_method' => 'pending_manual',
            'status' => Topup::STATUS_PENDING,
        ]);
    }

    public function test_tagihan_gateway_yang_sama_tetap_dikunci(): void
    {
        [$ortu, $siswa] = $this->ortuDenganAnak();
        $this->topup($siswa, $ortu, 'doku');

        $response = $this->actingAs($ortu)->post(route('parent.topup.submit', $siswa), [
            'amount' => 75000,
            'method' => 'doku',
        ]);

        // Gateway yang sama HARUS ditolak (anti dobel-bayar).
        $response->assertRedirect(route('parent.topup.history'));
        $response->assertSessionHas('error');

        // Tidak ada tagihan gateway kedua.
        $this->assertSame(1, Topup::where('student_id', $siswa->id)
            ->where('payment_method', 'doku')
            ->count());
    }

    public function test_pesan_penolakan_menyebut_metode_alternatif(): void
    {
        [$ortu, $siswa] = $this->ortuDenganAnak();
        $this->topup($siswa, $ortu, 'doku');

        $response = $this->actingAs($ortu)->post(route('parent.topup.submit', $siswa), [
            'amount' => 75000,
            'method' => 'doku',
        ]);

        $pesan = (string) session('error');
        // Satu-satunya alternatif sekarang adalah topup manual. Label diambil
        // dari registry supaya test tidak rapuh saat teks tampilan diubah.
        $this->assertStringContainsString(\App\Support\PaymentMethod::label(\App\Support\PaymentMethod::MANUAL), $pesan);
    }

    // -----------------------------------------------------------------------
    // 2. BATAS MANUAL
    // -----------------------------------------------------------------------

    public function test_batas_manual_default_tiga_kali_per_24_jam(): void
    {
        [$ortu, $siswa] = $this->ortuDenganAnak();

        // Tiga pengajuan manual pertama harus lolos.
        for ($i = 0; $i < 3; $i++) {
            $r = $this->actingAs($ortu)->post(route('parent.topup.submit', $siswa), [
                'amount' => 50000,
                'method' => 'pending_manual',
            ]);
            $r->assertSessionMissing('error');
        }

        // Yang keempat ditolak.
        $r = $this->actingAs($ortu)->post(route('parent.topup.submit', $siswa), [
            'amount' => 50000,
            'method' => 'pending_manual',
        ]);
        $r->assertSessionHas('error');
        $this->assertStringContainsString('3x dalam 24 jam', (string) session('error'));

        $this->assertSame(3, Topup::where('student_id', $siswa->id)
            ->where('payment_method', 'pending_manual')
            ->count());
    }

    public function test_pengajuan_manual_yang_sudah_diproses_tidak_memakan_kuota(): void
    {
        [$ortu, $siswa] = $this->ortuDenganAnak();

        // 3 pengajuan lama yang sudah ditolak/sukses → tidak dihitung.
        $this->topup($siswa, $ortu, 'pending_manual', Topup::STATUS_FAILED);
        $this->topup($siswa, $ortu, 'pending_manual', Topup::STATUS_FAILED);
        $this->topup($siswa, $ortu, 'pending_manual', Topup::STATUS_SUCCESS);

        $r = $this->actingAs($ortu)->post(route('parent.topup.submit', $siswa), [
            'amount' => 50000,
            'method' => 'pending_manual',
        ]);

        $r->assertSessionMissing('error');
    }

    // -----------------------------------------------------------------------
    // 3. ISOLASI PER ORTU (tidak merambat ke user lain)
    // -----------------------------------------------------------------------

    public function test_tagihan_menggantung_orang_lain_tidak_memblokir_ortu_ini(): void
    {
        [$ortuA, $siswaA] = $this->ortuDenganAnak();
        [$ortuB, $siswaB] = $this->ortuDenganAnak();

        // Ortu B punya tagihan iPaymu menggantung.
        $this->topup($siswaB, $ortuB, 'doku');

        // Ortu A tetap bisa membuat tagihan iPaymu untuk anaknya sendiri.
        $r = $this->actingAs($ortuA)->post(route('parent.topup.submit', $siswaA), [
            'amount' => 50000,
            'method' => 'doku',
        ]);

        $r->assertSessionMissing('error');
    }

    public function test_batas_manual_ortu_lain_tidak_mengunci_ortu_ini(): void
    {
        [$ortuA, $siswaA] = $this->ortuDenganAnak();
        [$ortuB, $siswaB] = $this->ortuDenganAnak();

        // Ortu B mentok batas manual.
        for ($i = 0; $i < 3; $i++) {
            $this->topup($siswaB, $ortuB, 'pending_manual');
        }

        // Ortu A tetap bebas mengajukan manual.
        $r = $this->actingAs($ortuA)->post(route('parent.topup.submit', $siswaA), [
            'amount' => 50000,
            'method' => 'pending_manual',
        ]);

        $r->assertSessionMissing('error');
    }

    public function test_siswa_lain_dari_ortu_yang_sama_punya_kuota_sendiri(): void
    {
        [$ortu, $siswaA] = $this->ortuDenganAnak();

        // Anak kedua dari ortu yang sama.
        $siswaB = Student::create([
            'class_id' => $siswaA->class_id,
            'user_id' => $ortu->id,
            'name' => 'Anak Kedua ' . uniqid(),
            'nis' => 'NIS-' . uniqid(),
            'date_of_birth' => '2016-02-02',
            'phone' => '081234567890',
        ]);

        // Kuota siswa A habis.
        for ($i = 0; $i < 3; $i++) {
            $this->topup($siswaA, $ortu, 'pending_manual');
        }

        // Siswa B harus tetap bisa (kunci dibatasi per siswa).
        $r = $this->actingAs($ortu)->post(route('parent.topup.submit', $siswaB), [
            'amount' => 50000,
            'method' => 'pending_manual',
        ]);

        $r->assertSessionMissing('error');
    }

    public function test_ortu_tidak_bisa_topup_untuk_anak_orang_lain(): void
    {
        [$ortuA] = $this->ortuDenganAnak();
        [, $siswaB] = $this->ortuDenganAnak();

        $r = $this->actingAs($ortuA)->post(route('parent.topup.submit', $siswaB), [
            'amount' => 50000,
            'method' => 'pending_manual',
        ]);

        $r->assertForbidden();
    }
}
