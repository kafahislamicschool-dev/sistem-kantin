<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Topup;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * PEMBAYARAN TELAT: ortu membayar QRIS/VA setelah tagihan ditutup otomatis.
 *
 * Uang sudah diterima gateway. Menolak kredit berarti saldo anak tidak
 * bertambah padahal ortu sudah bayar — kerugian nyata.
 */
class LatePaymentTest extends TestCase
{
    use RefreshDatabase;

    private function siswa(): Student
    {
        $kelas = SchoolClass::create([
            'name' => 'Kelas ' . uniqid(),
            'daily_limit_regular' => 100000,
            'daily_limit_free_day' => 100000,
        ]);

        return Student::create([
            'class_id' => $kelas->id,
            'name' => 'Anak ' . uniqid(),
            'nis' => 'NIS-' . uniqid(),
            'date_of_birth' => '2015-05-10',
        ]);
    }

    private function tagihan(Student $student, string $status, string $method = 'doku'): Topup
    {
        return Topup::create([
            'order_id' => Topup::generateOrderId((int) $student->id),
            'student_id' => $student->id,
            'parent_id' => \App\Models\User::factory()->create()->id,
            'amount' => 50000,
            'payment_method' => $method,
            'status' => $status,
        ]);
    }

    public function test_pembayaran_telat_setelah_kedaluwarsa_tetap_dikredit(): void
    {
        $student = $this->siswa();
        $topup = $this->tagihan($student, Topup::STATUS_EXPIRED);

        $credited = app(\App\Services\DokuTopupService::class)
            ->creditTopup($topup, 'TRX-LATE-1', true);

        $this->assertTrue($credited);
        $this->assertSame(Topup::STATUS_SUCCESS, $topup->fresh()->status);
        $this->assertSame(50000.0, (float) $student->fresh()->wallet_balance);

        // Jejak audit wajib ada: admin mencari pembayaran telat di activity_logs,
        // bukan di file log. Tanpa baris ini kejadiannya tidak pernah terlihat.
        $this->assertDatabaseHas('activity_logs', [
            'event' => 'topup_late_payment',
            'subject_id' => $topup->id,
        ]);
        $this->assertStringContainsString('TELAT', (string) $topup->fresh()->review_note);
    }

    public function test_doku_pembayaran_telat_setelah_kedaluwarsa_tetap_dikredit(): void
    {
        $student = $this->siswa();
        $topup = $this->tagihan($student, Topup::STATUS_EXPIRED, 'doku');

        // Pintu masuk nyata callback Doku: signature lolos & nominal cocok dengan
        // hasil re-verifikasi ke API Doku, jadi $verifiedFunds = true.
        $credited = app(\App\Services\DokuTopupService::class)->creditTopup($topup, 'TRX-LATE-3', true);

        $this->assertTrue($credited);
        $this->assertSame(Topup::STATUS_SUCCESS, $topup->fresh()->status);
        $this->assertSame(50000.0, (float) $student->fresh()->wallet_balance);

        $this->assertDatabaseHas('activity_logs', [
            'event' => 'topup_late_payment',
            'subject_id' => $topup->id,
        ]);
        $this->assertStringContainsString('TELAT', (string) $topup->fresh()->review_note);
    }

    public function test_doku_tagihan_kedaluwarsa_tanpa_bukti_dana_tidak_dikredit(): void
    {
        $student = $this->siswa();
        $topup = $this->tagihan($student, Topup::STATUS_EXPIRED, 'doku');

        $credited = app(\App\Services\DokuTopupService::class)->creditTopup($topup, 'TRX-LATE-4', false);

        $this->assertFalse($credited);
        // Status TETAP expired: tanpa bukti dana, tidak ada yang boleh berubah.
        $this->assertSame(Topup::STATUS_EXPIRED, $topup->fresh()->status);
        $this->assertSame(0.0, (float) $student->fresh()->wallet_balance);
        $this->assertDatabaseMissing('activity_logs', [
            'event' => 'topup_late_payment',
            'subject_id' => $topup->id,
        ]);
    }

    public function test_tagihan_kedaluwarsa_tanpa_bukti_dana_tidak_dikredit(): void
    {
        $student = $this->siswa();
        $topup = $this->tagihan($student, Topup::STATUS_EXPIRED);

        // verifiedFunds=false: pemanggil BELUM membuktikan dana masuk.
        $credited = app(\App\Services\DokuTopupService::class)
            ->creditTopup($topup, 'TRX-LATE-2', false);

        $this->assertFalse($credited);
        $this->assertSame(0.0, (float) $student->fresh()->wallet_balance);
    }

    public function test_tagihan_yang_sudah_sukses_tidak_dikredit_dua_kali(): void
    {
        $student = $this->siswa();
        $topup = $this->tagihan($student, Topup::STATUS_SUCCESS);

        $credited = app(\App\Services\DokuTopupService::class)
            ->creditTopup($topup, 'TRX-DOUBLE', true);

        $this->assertFalse($credited);
        $this->assertSame(0.0, (float) $student->fresh()->wallet_balance);
    }

    public function test_tagihan_yang_ditolak_tidak_pernah_dikredit_otomatis(): void
    {
        $student = $this->siswa();
        $topup = $this->tagihan($student, 'failed');

        $credited = app(\App\Services\DokuTopupService::class)
            ->creditTopup($topup, 'TRX-FAILED', true);

        $this->assertFalse($credited);
        $this->assertSame(0.0, (float) $student->fresh()->wallet_balance);
    }
}
