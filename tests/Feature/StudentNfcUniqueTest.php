<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Aturan kartu NFC: satu kartu hanya untuk satu siswa.
 *
 * Nomor HP sengaja TIDAK unik — satu orang tua boleh memakai nomor yang
 * sama untuk beberapa anak, karena nomor itu dipakai untuk login dan
 * mendeteksi saudara. Yang harus unik hanya kartu NFC.
 */
class StudentNfcUniqueTest extends TestCase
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

    private function siswa(array $override = []): Student
    {
        return Student::create(array_merge([
            'class_id' => $this->kelas()->id,
            'name' => 'Siswa ' . uniqid(),
            'nis' => 'NIS-' . uniqid(),
            'phone' => '0812' . random_int(10000000, 99999999),
            'date_of_birth' => '2015-05-10',
        ], $override));
    }

    private function payload(Student $s, array $override = []): array
    {
        return array_merge([
            'name' => $s->name,
            'nis' => $s->nis,
            'date_of_birth' => optional($s->date_of_birth)->format('Y-m-d') ?? '2015-05-10',
            'phone' => $s->phone ?? '081234567890',
            'class_id' => $s->class_id,
            'nfc_card_id' => $s->nfc_card_id,
        ], $override);
    }

    public function test_tambah_siswa_dengan_kartu_yang_sudah_dipakai_ditolak_dan_menyebut_pemiliknya(): void
    {
        $pemilik = $this->siswa(['name' => 'Budi Kecil', 'nis' => 'NIS-1001', 'nfc_card_id' => 'CARD001']);

        $response = $this->actingAs($this->admin())->post(route('students.store'), [
            'name' => 'Siswa Baru',
            'nis' => 'NIS-BARU-1',
            'date_of_birth' => '2016-01-01',
            'phone' => '081200000001',
            'class_id' => $this->kelas()->id,
            'nfc_card_id' => 'CARD001',
        ]);

        $response->assertSessionHasErrors('nfc_card_id');

        $pesan = session('errors')->first('nfc_card_id');
        $this->assertStringContainsString('sudah dipakai', $pesan);
        $this->assertStringContainsString('Budi Kecil', $pesan);
        $this->assertStringContainsString('1001', $pesan);

        // Siswa baru tidak boleh tercipta sama sekali.
        $this->assertDatabaseMissing('students', ['nis' => 'NIS-BARU-1']);
        $this->assertSame('CARD001', $pemilik->fresh()->nfc_card_id);
    }

    public function test_edit_siswa_ke_kartu_milik_siswa_lain_ditolak(): void
    {
        $this->siswa(['name' => 'Budi Kecil', 'nis' => 'NIS-1001', 'nfc_card_id' => 'CARD001']);
        $target = $this->siswa(['name' => 'Siti', 'nis' => 'NIS-1002', 'nfc_card_id' => 'CARD002']);

        $response = $this->actingAs($this->admin())->put(
            route('students.update', $target->id),
            $this->payload($target, ['nfc_card_id' => 'CARD001'])
        );

        $response->assertSessionHasErrors('nfc_card_id');
        $this->assertStringContainsString('Budi Kecil', session('errors')->first('nfc_card_id'));

        // Kartu target tidak berubah.
        $this->assertSame('CARD002', $target->fresh()->nfc_card_id);
    }

    public function test_siswa_boleh_menyimpan_ulang_kartunya_sendiri(): void
    {
        $s = $this->siswa(['nfc_card_id' => 'CARD-SENDIRI']);

        $response = $this->actingAs($this->admin())->put(
            route('students.update', $s->id),
            $this->payload($s, ['name' => 'Nama Baru'])
        );

        $response->assertSessionHasNoErrors();
        $this->assertSame('CARD-SENDIRI', $s->fresh()->nfc_card_id);
        $this->assertSame('Nama Baru', $s->fresh()->name);
    }

    public function test_kartu_kosong_boleh_dan_tersimpan_null(): void
    {
        $tanpaKartuA = $this->siswa(['nfc_card_id' => null]);
        $tanpaKartuB = $this->siswa(['nfc_card_id' => null]);

        // Dua siswa tanpa kartu tidak boleh saling bentrok.
        $this->assertNull($tanpaKartuA->fresh()->nfc_card_id);
        $this->assertNull($tanpaKartuB->fresh()->nfc_card_id);

        $s = $this->siswa(['nfc_card_id' => 'CARD-ADA']);

        $response = $this->actingAs($this->admin())->put(
            route('students.update', $s->id),
            $this->payload($s, ['nfc_card_id' => ''])
        );

        $response->assertSessionHasNoErrors();
        $this->assertNull($s->fresh()->nfc_card_id, 'Kartu kosong harus tersimpan NULL, bukan string kosong.');
    }

    public function test_nomor_hp_boleh_sama_untuk_beberapa_anak(): void
    {
        $ortu = User::factory()->create(['role' => 'parent']);

        $kakak = $this->siswa(['phone' => '081234567890', 'user_id' => $ortu->id]);
        $adik = $this->siswa(['phone' => '081234567890']);

        // Nomor HP sama = keluarga yang sama, bukan duplikat yang harus ditolak.
        $this->assertSame('081234567890', $kakak->fresh()->phone);
        $this->assertSame('081234567890', $adik->fresh()->phone);
    }

    public function test_edit_data_siswa_tercatat_di_activity_log(): void
    {
        $s = $this->siswa(['nfc_card_id' => 'CARD-LAMA', 'date_of_birth' => '2015-05-10']);

        $this->actingAs($this->admin())->put(
            route('students.update', $s->id),
            $this->payload($s, ['nfc_card_id' => 'CARD-BARU', 'date_of_birth' => '2014-02-02'])
        );

        $log = ActivityLog::where('event', 'student_updated')->latest('id')->first();

        $this->assertNotNull($log, 'Perubahan data siswa harus tercatat di activity log.');
        $this->assertSame($s->id, $log->subject_id);
        $this->assertArrayHasKey('nfc_card_id', $log->changes);
        $this->assertSame('CARD-LAMA', $log->changes['nfc_card_id']['dari']);
        $this->assertSame('CARD-BARU', $log->changes['nfc_card_id']['ke']);
    }

    public function test_edit_tanpa_perubahan_tidak_membuat_log_baru(): void
    {
        $s = $this->siswa(['nfc_card_id' => 'CARD-SAMA']);

        $this->actingAs($this->admin())->put(
            route('students.update', $s->id),
            $this->payload($s)
        );

        $this->assertSame(0, ActivityLog::where('event', 'student_updated')->count());
    }

    public function test_perubahan_kartu_tidak_menyentuh_saldo(): void
    {
        $s = $this->siswa(['nfc_card_id' => 'CARD-A']);
        $s->wallet_balance = 50000;
        $s->save();

        $this->actingAs($this->admin())->put(
            route('students.update', $s->id),
            $this->payload($s, ['nfc_card_id' => 'CARD-B', 'wallet_balance' => 999999999])
        );

        $this->assertSame('CARD-B', $s->fresh()->nfc_card_id);
        $this->assertEquals(50000, (float) $s->fresh()->wallet_balance, 'Saldo tidak boleh berubah lewat form edit siswa.');
    }
}
