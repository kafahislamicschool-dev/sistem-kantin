<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Topup;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Lanjut-bayar tagihan gateway + kunci tagihan ganda.
 *
 * Kasus nyata yang memicu ini: ortu sudah sampai halaman QRIS/VA, menekan
 * "kembali", lalu tidak bisa menemukan tagihannya lagi — padahal transaksinya
 * masih hidup di sisi gateway.
 */
class ResumePaymentTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Akun orang tua yang BENAR-BENAR berrole `parent`.
     *
     * PENTING: `role` sudah dikeluarkan dari $fillable User (pengerasan
     * keamanan). Akibatnya create(['role' => 'parent']) DIABAIKAN — dan
     * karena factory menyisipkan email_verified_at, akun hasil factory
     * jatuh ke default DB 'parent' tapi tetap lolos verifikasi. Di sini
     * role diset eksplisit lewat forceFill supaya tes tidak bergantung
     * pada default kolom.
     */
    private function ortu(): User
    {
        $u = User::factory()->create();
        $u->forceFill(['role' => 'parent', 'email_verified_at' => now()])->save();

        return $u;
    }

    /** Pastikan kata sandi cocok apa pun setelan hashing di lingkungan tes. */
    private function aturSandi(User $u): User
    {
        $u->forceFill(['password' => Hash::make('password')])->save();

        return $u;
    }

    private function siswa(User $ortu): Student
    {
        $kelas = SchoolClass::create([
            'name' => 'Kelas ' . uniqid(),
            'daily_limit_regular' => 100000,
            'daily_limit_free_day' => 100000,
        ]);

        return Student::create([
            'class_id' => $kelas->id,
            'user_id' => $ortu->id,
            'name' => 'Anak ' . uniqid(),
            'nis' => 'NIS-' . uniqid(),
            'date_of_birth' => '2015-05-10',
        ]);
    }

    private function tagihan(Student $student, array $atribut = []): Topup
    {
        $createdAt = $atribut['created_at'] ?? null;
        unset($atribut['created_at']);

        $topup = Topup::create(array_merge([
            'order_id' => Topup::generateOrderId((int) $student->id),
            'student_id' => $student->id,
            'parent_id' => $student->user_id,
            'amount' => 50000,
            'payment_method' => 'doku',
            'status' => Topup::STATUS_PENDING,
            'payment_url' => 'https://staging.doku.com/checkout-link-v2/1234567890123456789',
        ], $atribut));

        if ($createdAt !== null) {
            // create() mengabaikan created_at bila tidak ada di $fillable;
            // update() di belakang forceFill supaya waktu benar-benar mundur.
            $topup->forceFill(['created_at' => $createdAt])->saveQuietly();
            $topup->refresh();
        }

        return $topup;
    }

    // ------------------------------------------------------------------
    // LANJUTKAN PEMBAYARAN
    // ------------------------------------------------------------------

    public function test_ortu_bisa_membuka_ulang_qris_yang_sama(): void
    {
        $ortu = $this->ortu();
        $student = $this->siswa($ortu);
        $topup = $this->tagihan($student);

        $this->actingAs($this->aturSandi($ortu))
            ->get(route('parent.topup.resume', $topup))
            ->assertRedirect('https://staging.doku.com/checkout-link-v2/1234567890123456789');
    }

    public function test_ortu_lain_tidak_bisa_membuka_tagihan_orang(): void
    {
        $pemilik = $this->ortu();
        $student = $this->siswa($pemilik);
        $topup = $this->tagihan($student);

        $penyusup = $this->ortu();

        $this->actingAs($penyusup)
            ->get(route('parent.topup.resume', $topup))
            ->assertForbidden();
    }

    public function test_tagihan_lama_tanpa_url_dibangkitkan_ulang(): void
    {
        $ortu = $this->ortu();
        $student = $this->siswa($ortu);
        // Tagihan dibuat sebelum kolom payment_url ada.
        $topup = $this->tagihan($student, ['payment_url' => null]);

        $this->assertFalse($topup->fresh()->canResumePayment());

        // Doku dimatikan (kredensial kosong) supaya tes tidak memanggil API
        // sungguhan; jalur pembangkitan harus gagal dengan pesan yang jelas,
        // BUKAN menyembunyikan tombolnya.
        config(['kantin.doku.client_id' => '', 'kantin.doku.secret_key' => '']);

        $this->actingAs($ortu)
            ->get(route('parent.topup.resume', $topup))
            ->assertRedirect(route('parent.topup.history'))
            ->assertSessionHas('error');
    }

    public function test_riwayat_tetap_menampilkan_tombol_untuk_tagihan_lama(): void
    {
        $ortu = $this->ortu();
        $student = $this->siswa($ortu);
        $topup = $this->tagihan($student, ['payment_url' => null]);

        // Regresi: tombol pernah disembunyikan sehingga ortu kehilangan
        // satu-satunya jalan ke halaman bayar.
        $this->actingAs($ortu)
            ->get(route('parent.topup.history'))
            ->assertOk()
            ->assertSee('Lanjutkan Pembayaran')
            ->assertSee(route('parent.topup.resume', $topup), false);
    }

    public function test_tagihan_sudah_dibayar_tidak_bisa_dilanjutkan(): void
    {
        $ortu = $this->ortu();
        $student = $this->siswa($ortu);
        $topup = $this->tagihan($student, ['status' => 'success']);

        $this->actingAs($ortu)
            ->get(route('parent.topup.resume', $topup))
            ->assertRedirect(route('parent.topup.history'))
            ->assertSessionHas('error');
    }

    public function test_tagihan_kedaluwarsa_tidak_bisa_dilanjutkan(): void
    {
        $ortu = $this->ortu();
        $student = $this->siswa($ortu);
        $topup = $this->tagihan($student, [
            'created_at' => now()->subHours(30),
        ]);

        $this->actingAs($ortu)
            ->get(route('parent.topup.resume', $topup))
            ->assertRedirect(route('parent.topup.history'))
            ->assertSessionHas('error');
    }

    // ------------------------------------------------------------------
    // KUNCI TAGIHAN GANDA
    // ------------------------------------------------------------------

    public function test_ortu_tidak_bisa_membuat_tagihan_baru_selagi_ada_yang_menggantung(): void
    {
        $ortu = $this->ortu();
        $student = $this->siswa($ortu);
        $this->tagihan($student);

        $this->actingAs($ortu)
            ->post(route('parent.topup.submit', $student), [
                'amount' => 50000,
                'method' => 'doku',
            ])
            ->assertRedirect(route('parent.topup.history'))
            ->assertSessionHas('error');

        $this->assertSame(1, Topup::where('student_id', $student->id)->count());
    }

    public function test_kunci_terbuka_setelah_tagihan_kedaluwarsa(): void
    {
        $ortu = $this->ortu();
        $student = $this->siswa($ortu);
        // Lewat 24 jam: tidak boleh mengunci ortu selamanya.
        $this->tagihan($student, ['created_at' => now()->subHours(30)]);

        $this->actingAs($ortu)->post(route('parent.topup.submit', $student), [
            'amount' => 50000,
            'method' => 'pending_manual',
        ]);

        // Pengajuan manual tidak lagi terhalang karena tagihan gateway lama
        // sudah lewat masa berlaku.
        $this->assertSame(
            1,
            Topup::where('student_id', $student->id)
                ->where('payment_method', 'pending_manual')
                ->count()
        );
    }

    public function test_tagihan_manual_tidak_menghalangi_topup_gateway(): void
    {
        $ortu = $this->ortu();
        $student = $this->siswa($ortu);
        $this->tagihan($student, ['payment_method' => 'pending_manual', 'payment_url' => null]);

        $this->actingAs($ortu)->post(route('parent.topup.submit', $student), [
            'amount' => 50000,
            'method' => 'pending_manual',
        ]);

        $this->assertSame(
            2,
            Topup::where('student_id', $student->id)->where('status', Topup::STATUS_PENDING)->count()
        );
    }

    public function test_riwayat_menampilkan_tombol_lanjutkan(): void
    {
        $ortu = $this->ortu();
        $student = $this->siswa($ortu);
        $topup = $this->tagihan($student);

        $this->actingAs($ortu)
            ->get(route('parent.topup.history'))
            ->assertOk()
            ->assertSee('Lanjutkan Pembayaran')
            ->assertSee(route('parent.topup.resume', $topup), false);
    }
}
