<?php

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Models\WalletLog;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * UJI REGRESI IMPORT SISWA — kolom lengkap.
 *
 * Semua test di sini menjaga janji yang pernah rusak di produksi:
 *  1. Tanggal Excel (serial number) HARUS diterima, bukan ditolak.
 *  2. Saldo awal & NFC dari file HARUS benar-benar masuk + tercatat.
 *  3. Nomor HP ortu tidak boleh rusak saat dinormalisasi.
 *  4. Kolom asing harus DILAPORKAN, bukan dibuang diam-diam.
 */

function adminImport(): User
{
    return User::factory()->create(['role' => 'admin']);
}

function kelasImport(string $name = 'Kelas 7A'): SchoolClass
{
    return SchoolClass::firstOrCreate(['name' => $name]);
}

/** Buat file CSV sementara dari array baris. */
function csvImport(array $rows): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'imp') . '.csv';
    $fh = fopen($path, 'w');
    fwrite($fh, "\xEF\xBB\xBF");
    foreach ($rows as $row) {
        fputcsv($fh, $row, ',', '"', '\\');
    }
    fclose($fh);

    return new UploadedFile($path, 'data.csv', 'text/csv', null, true);
}

test('tanggal lahir dari sel tanggal Excel (serial number) diterima', function () {
    $admin = adminImport();
    $kelas = kelasImport();

    $path = tempnam(sys_get_temp_dir(), 'xls') . '.xlsx';
    $ss = new Spreadsheet();
    $sheet = $ss->getActiveSheet();
    $sheet->fromArray([['nis', 'nama', 'kelas', 'tanggal lahir']], null, 'A1');
    $sheet->fromArray([['E-001', 'Siswa Excel', $kelas->name]], null, 'A2');

    // Ini yang benar-benar terjadi bila admin mengetik tanggal di Excel.
    $sheet->setCellValue('D2', ExcelDate::PHPToExcel(new DateTime('2015-08-17')));
    $sheet->getStyle('D2')->getNumberFormat()->setFormatCode('yyyy-mm-dd');
    (new Xlsx($ss))->save($path);

    $file = new UploadedFile($path, 'data.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

    $this->actingAs($admin)->post('/students/import/preview', ['file' => $file])->assertOk();
    $this->actingAs($admin)->post('/students/import/commit');

    $siswa = Student::where('nis', 'E-001')->firstOrFail();

    // Kolom date_of_birth di-cast ke date oleh model, jadi bandingkan
    // lewat format Y-m-d agar tidak bergantung pada representasi mentah.
    expect($siswa->date_of_birth->format('Y-m-d'))->toBe('2015-08-17');
});

test('saldo awal dari file benar-benar masuk dan tercatat di WalletLog', function () {
    $admin = adminImport();
    $kelas = kelasImport();

    $file = csvImport([
        ['nis', 'nama', 'kelas', 'saldo awal'],
        ['S-001', 'Siswa Bersaldo', $kelas->name, '50000'],
        ['S-002', 'Siswa Format Ribuan', $kelas->name, 'Rp 25.000'],
    ]);

    $this->actingAs($admin)->post('/students/import/preview', ['file' => $file])->assertOk();
    $this->actingAs($admin)->post('/students/import/commit');

    $a = Student::where('nis', 'S-001')->firstOrFail();
    $b = Student::where('nis', 'S-002')->firstOrFail();

    expect((float) $a->wallet_balance)->toBe(50000.0)
        ->and((float) $b->wallet_balance)->toBe(25000.0);

    // AUDIT: setiap saldo awal wajib punya jejak.
    expect(WalletLog::where('student_id', $a->id)->where('type', 'topup')->exists())->toBeTrue()
        ->and(WalletLog::where('student_id', $b->id)->where('new_balance', 25000)->exists())->toBeTrue();
});

test('saldo awal di atas batas ditolak, bukan disimpan sebagian', function () {
    $admin = adminImport();
    $kelas = kelasImport();

    $file = csvImport([
        ['nis', 'nama', 'kelas', 'saldo awal'],
        ['S-BIG', 'Saldo Kegedean', $kelas->name, '99999999'],
    ]);

    $this->actingAs($admin)->post('/students/import/preview', ['file' => $file])
        ->assertOk()
        ->assertSee('melebihi batas', false);

    $this->actingAs($admin)->post('/students/import/commit');

    expect(Student::where('nis', 'S-BIG')->exists())->toBeFalse();
});

test('saldo negatif ditolak', function () {
    $admin = adminImport();
    $kelas = kelasImport();

    $file = csvImport([
        ['nis', 'nama', 'kelas', 'saldo awal'],
        ['S-NEG', 'Saldo Minus', $kelas->name, '-5000'],
    ]);

    $this->actingAs($admin)->post('/students/import/preview', ['file' => $file])->assertOk();
    $this->actingAs($admin)->post('/students/import/commit');

    expect(Student::where('nis', 'S-NEG')->exists())->toBeFalse();
});

test('nomor NFC disimpan dalam huruf besar dan tersimpan ke siswa', function () {
    $admin = adminImport();
    $kelas = kelasImport();

    $file = csvImport([
        ['nis', 'nama', 'kelas', 'nfc'],
        ['N-001', 'Siswa NFC', $kelas->name, 'e28069150000401b'],
    ]);

    $this->actingAs($admin)->post('/students/import/preview', ['file' => $file])->assertOk();
    $this->actingAs($admin)->post('/students/import/commit');

    expect(Student::where('nis', 'N-001')->value('nfc_card_id'))->toBe('E28069150000401B');
});

test('NFC duplikat di dalam satu file ditolak', function () {
    $admin = adminImport();
    $kelas = kelasImport();

    $file = csvImport([
        ['nis', 'nama', 'kelas', 'nfc'],
        ['N-002', 'Pertama', $kelas->name, 'AABBCCDD'],
        ['N-003', 'Kedua', $kelas->name, 'AABBCCDD'],
    ]);

    $this->actingAs($admin)->post('/students/import/preview', ['file' => $file])
        ->assertOk()
        ->assertSee('duplikat di dalam file', false);

    $this->actingAs($admin)->post('/students/import/commit');

    // Hanya baris pertama yang boleh masuk.
    expect(Student::where('nis', 'N-002')->exists())->toBeTrue()
        ->and(Student::where('nis', 'N-003')->exists())->toBeFalse();
});

test('NFC yang sudah dipakai siswa lain ditolak', function () {
    $admin = adminImport();
    $kelas = kelasImport();

    $existing = new Student();
    $existing->nis = 'N-LAMA';
    $existing->name = 'Siswa Lama';
    $existing->class_id = $kelas->id;
    $existing->nfc_card_id = 'DEADBEEF';
    $existing->wallet_balance = 0;
    $existing->status = 'active';
    $existing->save();

    $file = csvImport([
        ['nis', 'nama', 'kelas', 'nfc'],
        ['N-BARU', 'Siswa Baru', $kelas->name, 'DEADBEEF'],
    ]);

    $this->actingAs($admin)->post('/students/import/preview', ['file' => $file])
        ->assertOk()
        ->assertSee('sudah dipakai siswa lain', false);

    $this->actingAs($admin)->post('/students/import/commit');

    expect(Student::where('nis', 'N-BARU')->exists())->toBeFalse();
});

test('NFC dengan format bukan hex ditolak', function () {
    $admin = adminImport();
    $kelas = kelasImport();

    $file = csvImport([
        ['nis', 'nama', 'kelas', 'nfc'],
        ['N-004', 'NFC Ngawur', $kelas->name, 'KARTU-<script>'],
    ]);

    $this->actingAs($admin)->post('/students/import/preview', ['file' => $file])->assertOk();
    $this->actingAs($admin)->post('/students/import/commit');

    expect(Student::where('nis', 'N-004')->exists())->toBeFalse();
});

test('kolom yang tidak dikenali dilaporkan, tidak dibuang diam-diam', function () {
    $admin = adminImport();
    $kelas = kelasImport();

    $file = csvImport([
        ['nis', 'nama', 'kelas', 'kolom ajaib'],
        ['X-001', 'Siswa X', $kelas->name, 'nilai'],
    ]);

    $this->actingAs($admin)->post('/students/import/preview', ['file' => $file])
        ->assertOk()
        ->assertSee('kolom ajaib', false)
        ->assertSee('diabaikan', false);
});

test('template CSV memuat semua kolom yang didukung importer', function () {
    $admin = adminImport();

    $response = $this->actingAs($admin)->get('/students/import/template');
    $response->assertOk();

    $body = $response->streamedContent();
    $firstLine = strtok(ltrim($body, "\xEF\xBB\xBF"), "\n");

    expect($firstLine)->toContain('nis')
        ->toContain('nama')
        ->toContain('kelas')
        ->toContain('tanggal lahir')
        ->toContain('no hp')
        ->toContain('nfc')
        ->toContain('saldo awal');
});

test('tombol Template CSV lama menunjuk ke template yang sama dengan importer', function () {
    $admin = adminImport();

    $lama = $this->actingAs($admin)->get('/students-template/download');
    $baru = $this->actingAs($admin)->get('/students/import/template');

    $lama->assertOk();
    $baru->assertOk();

    expect($lama->streamedContent())->toBe($baru->streamedContent());
});

test('nomor HP orang tua tidak kehilangan digit saat dinormalisasi', function () {
    $admin = adminImport();
    $kelas = kelasImport();

    $file = csvImport([
        ['nis', 'nama', 'kelas', 'no hp'],
        ['HP-100', 'Satu', $kelas->name, '081234567890'],
        ['HP-101', 'Dua', $kelas->name, '+62 812-3456-7890'],
        ['HP-102', 'Tiga', $kelas->name, '6281234567890'],
    ]);

    $this->actingAs($admin)->post('/students/import/preview', ['file' => $file])->assertOk();
    $this->actingAs($admin)->post('/students/import/commit');

    foreach (['HP-100', 'HP-101', 'HP-102'] as $nis) {
        expect(Student::where('nis', $nis)->value('phone'))->toBe('081234567890');
    }
});

test('tanpa kolom no hp siswa tetap diimport tapi diberi peringatan', function () {
    $admin = adminImport();
    $kelas = kelasImport();

    $file = csvImport([
        ['nis', 'nama', 'kelas'],
        ['NP-001', 'Tanpa HP', $kelas->name],
    ]);

    $this->actingAs($admin)->post('/students/import/preview', ['file' => $file])
        ->assertOk()
        ->assertSee('Portal Orang Tua', false);

    $this->actingAs($admin)->post('/students/import/commit');

    expect(Student::where('nis', 'NP-001')->exists())->toBeTrue();
});

test('import massal dengan semua kolom sekaligus berjalan utuh', function () {
    $admin = adminImport();
    $kelas = kelasImport();

    $file = csvImport([
        ['nis', 'nama', 'kelas', 'tanggal lahir', 'no hp', 'nfc', 'saldo awal', 'email'],
        ['ALL-001', 'Lengkap Sekali', $kelas->name, '17/08/2015', '081298765432', 'E28069150000401C', '75000', 'siswa@contoh.com'],
    ]);

    $this->actingAs($admin)->post('/students/import/preview', ['file' => $file])->assertOk();
    $this->actingAs($admin)->post('/students/import/commit');

    $siswa = Student::where('nis', 'ALL-001')->firstOrFail();

    expect($siswa->name)->toBe('Lengkap Sekali')
        ->and($siswa->date_of_birth->format('Y-m-d'))->toBe('2015-08-17')
        ->and($siswa->phone)->toBe('081298765432')
        ->and($siswa->nfc_card_id)->toBe('E28069150000401C')
        ->and((float) $siswa->wallet_balance)->toBe(75000.0)
        ->and($siswa->email)->toBe('siswa@contoh.com');
});
