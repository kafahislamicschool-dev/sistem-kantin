<?php

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\StudentImportService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;

/**
 * PORTAL ORANG TUA — FASE 1 (Data Foundation) tests.
 *
 * Menguji:
 *  - Kolom date_of_birth ada & nullable + index komposit.
 *  - CRUD siswa menyimpan tanggal lahir.
 *  - Bulk import CSV & XLSX: preview, validasi per baris, duplikat, commit.
 */

beforeEach(function () {
    if (! Schema::hasTable('students')) {
        $this->markTestSkipped('Tabel students tidak tersedia.');
    }
});

function buatKelas(string $name = 'Kelas 1'): SchoolClass
{
    return SchoolClass::create([
        'name' => $name,
        'daily_limit_regular' => 100000,
        'daily_limit_free_day' => 100000,
    ]);
}

function adminKantin(): User
{
    $u = User::factory()->create();
    $u->forceFill(['role' => 'admin'])->save();

    return $u;
}

// ---------------------------------------------------------------------------
// Skema
// ---------------------------------------------------------------------------

test('kolom date_of_birth ada dan nullable', function () {
    expect(Schema::hasColumn('students', 'date_of_birth'))->toBeTrue();

    $kelas = buatKelas();
    $siswa = Student::create([
        'class_id' => $kelas->id,
        'name' => 'Tanpa Tanggal Lahir',
        'nis' => 'DOB-NULL-1',
    ]);

    expect($siswa->fresh()->date_of_birth)->toBeNull();
});

test('date_of_birth di-cast menjadi date', function () {
    $kelas = buatKelas();
    $siswa = Student::create([
        'class_id' => $kelas->id,
        'name' => 'Dengan Tanggal Lahir',
        'nis' => 'DOB-1',
        'date_of_birth' => '2015-08-17',
    ]);

    expect($siswa->fresh()->date_of_birth)->toBeInstanceOf(\Illuminate\Support\Carbon::class);
    expect($siswa->fresh()->date_of_birth->format('Y-m-d'))->toBe('2015-08-17');
});

// ---------------------------------------------------------------------------
// CRUD admin menyimpan tanggal lahir
// ---------------------------------------------------------------------------

test('admin dapat menyimpan siswa baru dengan tanggal lahir', function () {
    $admin = adminKantin();
    $kelas = buatKelas('Kelas 2');

    $response = $this->actingAs($admin)->post('/students', [
        'name' => 'Siswa Baru',
        'nis' => 'CRUD-001',
        'date_of_birth' => '2016-01-20',
        'phone' => '081234567890',
        'class_id' => $kelas->id,
    ]);

    $response->assertRedirect(route('students.index'));

    $siswa = Student::where('nis', 'CRUD-001')->first();
    expect($siswa)->not->toBeNull();
    expect($siswa->date_of_birth->format('Y-m-d'))->toBe('2016-01-20');
    expect($siswa->phone)->toBe('081234567890');
});

test('admin dapat memperbarui tanggal lahir siswa', function () {
    $admin = adminKantin();
    $kelas = buatKelas();

    $siswa = Student::create([
        'class_id' => $kelas->id,
        'name' => 'Siswa Update',
        'nis' => 'CRUD-002',
        'date_of_birth' => '2015-01-01',
        'phone' => '081234567890',
    ]);

    $this->actingAs($admin)->put("/students/{$siswa->id}", [
        'name' => 'Siswa Update',
        'nis' => 'CRUD-002',
        'date_of_birth' => '2015-05-05',
        'phone' => '081234567890',
        'class_id' => $kelas->id,
    ])->assertRedirect(route('students.index'));

    expect($siswa->fresh()->date_of_birth->format('Y-m-d'))->toBe('2015-05-05');
});

// ---------------------------------------------------------------------------
// Import CSV
// ---------------------------------------------------------------------------

test('import CSV: preview memvalidasi dan commit menyimpan baris valid', function () {
    $admin = adminKantin();
    buatKelas('Kelas 3');

    $csv = "nis,nama,kelas,tanggal lahir\n" .
           "IMP-001,Ahmad Fauzan,Kelas 3,2015-08-17\n" .
           "IMP-002,Siti Aminah,Kelas 3,2015-03-02\n";

    $file = UploadedFile::fake()->createWithContent('siswa.csv', $csv);

    $response = $this->actingAs($admin)->post('/students/import/preview', ['file' => $file]);
    $response->assertOk();
    $response->assertSee('Ahmad Fauzan');
    $response->assertSee('Siti Aminah');

    // Belum tersimpan (preview only).
    expect(Student::where('nis', 'IMP-001')->exists())->toBeFalse();

    $this->actingAs($admin)->post('/students/import/commit')
        ->assertRedirect(route('students.index'));

    expect(Student::where('nis', 'IMP-001')->exists())->toBeTrue();
    expect(Student::where('nis', 'IMP-002')->exists())->toBeTrue();
    expect(Student::where('nis', 'IMP-001')->first()->date_of_birth->format('Y-m-d'))->toBe('2015-08-17');
});

test('import CSV: baris dengan kelas tidak dikenal dilaporkan error', function () {
    $admin = adminKantin();
    buatKelas('Kelas 4');

    $csv = "nis,nama,kelas,tanggal lahir\n" .
           "BAD-001,Siswa Salah Kelas,Kelas Tidak Ada,2015-01-01\n";

    $file = UploadedFile::fake()->createWithContent('siswa.csv', $csv);

    $response = $this->actingAs($admin)->post('/students/import/preview', ['file' => $file]);
    $response->assertOk();
    $response->assertSee('Kelas \'Kelas Tidak Ada\' tidak ditemukan');

    // Tidak ada baris valid → commit mengembalikan ke halaman import (bukan index).
    $this->actingAs($admin)->post('/students/import/commit')
        ->assertRedirect(route('students.import.page'));

    expect(Student::where('nis', 'BAD-001')->exists())->toBeFalse();
});

test('import CSV: NIS duplikat di dalam file ditolak', function () {
    $admin = adminKantin();
    buatKelas('Kelas 5');

    $csv = "nis,nama,kelas,tanggal lahir\n" .
           "DUP-001,Siswa A,Kelas 5,2015-01-01\n" .
           "DUP-001,Siswa B,Kelas 5,2015-02-02\n";

    $file = UploadedFile::fake()->createWithContent('siswa.csv', $csv);

    $this->actingAs($admin)->post('/students/import/preview', ['file' => $file])
        ->assertOk()
        ->assertSee('duplikat di dalam file');

    $this->actingAs($admin)->post('/students/import/commit');

    // Hanya satu yang tersimpan.
    expect(Student::where('nis', 'DUP-001')->count())->toBe(1);
});

test('import CSV: NIS yang sudah ada di sistem ditolak', function () {
    $admin = adminKantin();
    $kelas = buatKelas('Kelas 6');

    Student::create([
        'class_id' => $kelas->id,
        'name' => 'Sudah Ada',
        'nis' => 'EXIST-001',
    ]);

    $csv = "nis,nama,kelas,tanggal lahir\n" .
           "EXIST-001,Duplikat Sistem,Kelas 6,2015-01-01\n";

    $file = UploadedFile::fake()->createWithContent('siswa.csv', $csv);

    $this->actingAs($admin)->post('/students/import/preview', ['file' => $file])
        ->assertOk()
        ->assertSee('sudah terdaftar di sistem');
});

test('import CSV: tanggal lahir tidak valid dilaporkan', function () {
    $admin = adminKantin();
    buatKelas('Kelas 7');

    $csv = "nis,nama,kelas,tanggal lahir\n" .
           "DOB-BAD,Siswa Tanggal Salah,Kelas 7,bukan-tanggal\n";

    $file = UploadedFile::fake()->createWithContent('siswa.csv', $csv);

    $this->actingAs($admin)->post('/students/import/preview', ['file' => $file])
        ->assertOk()
        ->assertSee('tidak valid');
});

// ---------------------------------------------------------------------------
// Import XLSX
// ---------------------------------------------------------------------------

test('import XLSX: baris valid dapat di-preview dan di-commit', function () {
    $admin = adminKantin();
    buatKelas('Kelas 8');

    // Bangun file XLSX asli memakai PhpSpreadsheet.
    $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->fromArray([
        ['nis', 'nama', 'kelas', 'tanggal lahir'],
        ['XLS-001', 'Budi Xlsx', 'Kelas 8', '2014-12-25'],
        ['XLS-002', 'Citra Xlsx', 'Kelas 8', '2014-06-10'],
    ]);

    $tmp = tempnam(sys_get_temp_dir(), 'xlsx') . '.xlsx';
    (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save($tmp);

    $file = new UploadedFile($tmp, 'siswa.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

    $this->actingAs($admin)->post('/students/import/preview', ['file' => $file])
        ->assertOk()
        ->assertSee('Budi Xlsx')
        ->assertSee('Citra Xlsx');

    $this->actingAs($admin)->post('/students/import/commit')
        ->assertRedirect(route('students.index'));

    expect(Student::where('nis', 'XLS-001')->exists())->toBeTrue();
    expect(Student::where('nis', 'XLS-001')->first()->date_of_birth->format('Y-m-d'))->toBe('2014-12-25');

    @unlink($tmp);
});

test('import XLSX: header tanpa kolom nis/nama ditolak', function () {
    $admin = adminKantin();

    $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $spreadsheet->getActiveSheet()->fromArray([
        ['foo', 'bar'],
        ['1', '2'],
    ]);

    $tmp = tempnam(sys_get_temp_dir(), 'xlsx') . '.xlsx';
    (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save($tmp);

    $file = new UploadedFile($tmp, 'salah.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

    $this->actingAs($admin)->post('/students/import/preview', ['file' => $file])
        ->assertSessionHasErrors('file');

    @unlink($tmp);
});

// ---------------------------------------------------------------------------
// Keamanan & otorisasi
// ---------------------------------------------------------------------------

test('halaman import hanya untuk admin', function () {
    $this->get('/students/import')->assertRedirect('/login');

    $kasir = User::factory()->create();
    $kasir->forceFill(['role' => 'cashier'])->save();

    $this->actingAs($kasir)->get('/students/import')->assertRedirect(route('pos.index'));
});

test('template CSV dapat diunduh', function () {
    $admin = adminKantin();

    $response = $this->actingAs($admin)->get('/students/import/template');
    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('text/csv');
});

test('service import menolak baris melebihi batas maksimum', function () {
    $service = new StudentImportService();

    $rows = [];
    for ($i = 0; $i <= StudentImportService::MAX_ROWS; $i++) {
        $rows[] = ['nis' => "N{$i}", 'nama' => "Nama {$i}", 'kelas' => 'Kelas 1', 'tanggal lahir' => ''];
    }

    $csv = "nis,nama,kelas,tanggal lahir\n";
    foreach ($rows as $r) {
        $csv .= "{$r['nis']},{$r['nama']},{$r['kelas']},\n";
    }

    $file = UploadedFile::fake()->createWithContent('besar.csv', $csv);

    $parsed = $service->parse($file);

    expect($parsed['error'])->not->toBeNull();
    expect($parsed['error'])->toContain('batas maksimum');
});

// ---------------------------------------------------------------------------
// Import: kolom No. HP (FASE 4 — dipakai Portal Orang Tua)
// ---------------------------------------------------------------------------

test('import CSV menyimpan nomor HP dari kolom "no hp"', function () {
    $admin = adminKantin();
    buatKelas('Kelas 5');

    $csv = "nis,nama,kelas,tanggal lahir,no hp\n" .
           "HP-001,Budi, Kelas 5,2015-08-17,081234567890\n";

    $file = UploadedFile::fake()->createWithContent('siswa.csv', $csv);

    $this->actingAs($admin)->post('/students/import/preview', ['file' => $file])->assertOk();
    $this->actingAs($admin)->post('/students/import/commit')->assertRedirect(route('students.index'));

    expect(Student::where('nis', 'HP-001')->first()->phone)->toBe('081234567890');
});

test('import CSV menormalkan format nomor HP (+62, spasi, strip)', function () {
    $admin = adminKantin();
    buatKelas('Kelas 6');

    $csv = "nis,nama,kelas,tanggal lahir,no hp\n" .
           "HP-002,Ani, Kelas 6,2015-08-17,+62 812-3456-7890\n" .
           "HP-003,Cici, Kelas 6,2015-08-17,81234567890\n";

    $file = UploadedFile::fake()->createWithContent('siswa.csv', $csv);

    $this->actingAs($admin)->post('/students/import/preview', ['file' => $file])->assertOk();
    $this->actingAs($admin)->post('/students/import/commit')->assertRedirect(route('students.index'));

    expect(Student::where('nis', 'HP-002')->first()->phone)->toBe('081234567890')
        ->and(Student::where('nis', 'HP-003')->first()->phone)->toBe('081234567890');
});

test('import CSV tanpa kolom no hp tetap berjalan (kolom opsional)', function () {
    $admin = adminKantin();
    buatKelas('Kelas 7');

    $csv = "nis,nama,kelas,tanggal lahir\n" .
           "HP-004,Dodi, Kelas 7,2015-08-17\n";

    $file = UploadedFile::fake()->createWithContent('siswa.csv', $csv);

    $this->actingAs($admin)->post('/students/import/preview', ['file' => $file])->assertOk();
    $this->actingAs($admin)->post('/students/import/commit')->assertRedirect(route('students.index'));

    expect(Student::where('nis', 'HP-004')->first()->phone)->toBeNull();
});

test('import CSV menolak nomor HP yang tidak valid', function () {
    $admin = adminKantin();
    buatKelas('Kelas 8');

    $csv = "nis,nama,kelas,tanggal lahir,no hp\n" .
           "HP-005,Eka, Kelas 8,2015-08-17,12345\n";

    $file = UploadedFile::fake()->createWithContent('siswa.csv', $csv);

    $this->actingAs($admin)->post('/students/import/preview', ['file' => $file])
        ->assertOk()
        ->assertSee('tidak valid');

    expect(Student::where('nis', 'HP-005')->exists())->toBeFalse();
});

test('template CSV menyertakan kolom no hp', function () {
    $admin = adminKantin();

    $response = $this->actingAs($admin)->get(route('students.import.template'));
    $response->assertOk();

    // Body template = CSV yang di-stream (string kosong), bukan HTML —
    // jadi isinya dibaca lewat output buffer. BOM UTF-8 di awal ikut.
    expect($response->streamedContent())->toContain('no hp');
});
