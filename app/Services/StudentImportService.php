<?php

namespace App\Services;

use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Csv as CsvReader;

/**
 * PORTAL ORANG TUA — FASE 1 (Bulk Import Siswa)
 *
 * Service untuk membaca file CSV/XLSX berisi data siswa dan memvalidasi
 * setiap baris SEBELUM commit. Library: phpoffice/phpspreadsheet (sudah
 * terpasang sebagai dependency maatwebsite/excel) — dipilih karena sudah
 * ada di composer.lock, jadi tidak menambah dependency baru sama sekali.
 *
 * KEAMANAN & KETANGGUHAN:
 *  - Membaca file di memori terbatas; baris maksimum dibatasi (guard DoS).
 *  - Validasi per-baris: NIS wajib + unik (DB + dalam file), kelas harus
 *    cocok dengan nama kelas yang ada, tanggal lahir format valid.
 *  - Baris error TIDAK menggagalkan seluruh import: dilaporkan per baris.
 *    Commit tetap atomic (satu DB transaction).
 *  - Preview: parse + validasi tanpa menulis apa pun ke DB.
 */
class StudentImportService
{
    /** Batas maksimum baris data yang diproses (guard memori/DoS). */
    public const MAX_ROWS = 5000;

    /** Maksimum ukuran file (bytes) — 5 MB, selaras dengan validasi controller. */
    public const MAX_FILE_BYTES = 5 * 1024 * 1024;

    /**
     * Kolom yang diharapkan (urutan header fleksibel, dicocokkan by-name).
     */
    /**
     * FASE 4: kolom "no hp" ditambahkan karena Portal Orang Tua memakai
     * 4 digit terakhir nomor HP sebagai salah satu data pembanding.
     * Kolom ini OPSIONAL (baris tanpa HP tetap valid) — tetapi tanpa HP,
     * orang tua siswa tersebut belum bisa masuk portal.
     */
    public const EXPECTED_HEADERS = ['nis', 'nama', 'kelas', 'tanggal lahir', 'no hp'];

    /**
     * Parse file (CSV/XLSX) menjadi array baris mentah (associative).
     *
     * @return array{rows: array<int, array<string,string>>, header_map: array<string,string>, error: string|null}
     */
    public function parse(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());

        try {
            if (in_array($extension, ['csv', 'txt'], true)) {
                $sheetRows = $this->readCsv($file->getRealPath());
            } else {
                $sheetRows = $this->readSpreadsheet($file->getRealPath());
            }
        } catch (\Throwable $e) {
            // SEC: jangan bocorkan detail internal ke user; catat ke log.
            Log::error('Import siswa: gagal membaca file. ' . $e->getMessage());

            return ['rows' => [], 'header_map' => [], 'error' => 'File tidak bisa dibaca. Pastikan format CSV/XLSX benar dan tidak rusak.'];
        }

        // Buang baris kosong sepenuhnya.
        $sheetRows = array_values(array_filter($sheetRows, function ($row) {
            return is_array($row) && trim(implode('', array_map('strval', $row))) !== '';
        }));

        if (empty($sheetRows)) {
            return ['rows' => [], 'header_map' => [], 'error' => 'File kosong atau tidak ada baris data.'];
        }

        $header = array_shift($sheetRows);
        $headerMap = $this->mapHeaders($header);

        if (! isset($headerMap['nis']) || ! isset($headerMap['nama'])) {
            return [
                'rows' => [],
                'header_map' => [],
                'error' => 'Header wajib memuat kolom "nis" dan "nama". Header terdeteksi: ' . implode(', ', array_map('strval', $header)),
            ];
        }

        if (count($sheetRows) > self::MAX_ROWS) {
            return [
                'rows' => [],
                'header_map' => [],
                'error' => 'Jumlah baris melebihi batas maksimum ' . self::MAX_ROWS . ' baris.',
            ];
        }

        $rows = [];
        foreach ($sheetRows as $raw) {
            $row = [];
            foreach ($headerMap as $field => $index) {
                $row[$field] = isset($raw[$index]) ? trim((string) $raw[$index]) : '';
            }
            $rows[] = $row;
        }

        return ['rows' => $rows, 'header_map' => $headerMap, 'error' => null];
    }

    /**
     * Validasi seluruh baris tanpa menyentuh DB (untuk preview).
     *
     * @param  array<int, array<string,string>>  $rows
     * @return array{valid: array, invalid: array, summary: array}
     */
    public function validate(array $rows): array
    {
        // Peta nama kelas (case-insensitive) → id. Satu query saja.
        $classes = SchoolClass::query()->get(['id', 'name'])->keyBy(function ($c) {
            return mb_strtolower(trim($c->name));
        });

        // NIS yang sudah ada di DB → set untuk cek duplikat cepat.
        $existingNis = Student::query()->whereNotNull('nis')->pluck('nis')
            ->map(fn ($v) => (string) $v)->flip()->all();

        $valid = [];
        $invalid = [];
        $seenNis = []; // deteksi duplikat DI DALAM file itu sendiri

        foreach ($rows as $i => $row) {
            $lineNumber = $i + 2; // +1 header, +1 karena baris manusia mulai dari 1
            $errors = [];

            $nis = $row['nis'] ?? '';
            $nama = $row['nama'] ?? '';
            $kelasName = $row['kelas'] ?? '';
            $dob = $row['tanggal lahir'] ?? '';
            $phone = $row['no hp'] ?? '';

            // --- NIS wajib ---
            if ($nis === '') {
                $errors[] = 'NIS wajib diisi.';
            } elseif (mb_strlen($nis) > 64) {
                $errors[] = 'NIS terlalu panjang (maks 64 karakter).';
            } elseif (! preg_match('/^[A-Za-z0-9\-\/]+$/', $nis)) {
                $errors[] = 'NIS hanya boleh huruf, angka, tanda hubung, dan garis miring.';
            } elseif (isset($seenNis[$nis])) {
                $errors[] = "NIS '$nis' duplikat di dalam file (baris {$seenNis[$nis]}).";
            } elseif (isset($existingNis[$nis])) {
                $errors[] = "NIS '$nis' sudah terdaftar di sistem.";
            }

            // --- Nama wajib ---
            if ($nama === '') {
                $errors[] = 'Nama wajib diisi.';
            } elseif (mb_strlen($nama) > 255) {
                $errors[] = 'Nama terlalu panjang (maks 255 karakter).';
            }

            // --- Kelas wajib cocok dengan nama kelas existing ---
            $classId = null;
            if ($kelasName === '') {
                $errors[] = 'Kelas wajib diisi.';
            } else {
                $key = mb_strtolower(trim($kelasName));
                if (! $classes->has($key)) {
                    $errors[] = "Kelas '{$kelasName}' tidak ditemukan. Buat kelas dulu di menu Kelas.";
                } else {
                    $classId = $classes->get($key)->id;
                }
            }

            // --- Tanggal lahir: opsional, tapi kalau diisi harus format valid ---
            $dobNormalized = null;
            if ($dob !== '') {
                $dobNormalized = $this->normalizeDate($dob);
                if ($dobNormalized === null) {
                    $errors[] = "Tanggal lahir '{$dob}' tidak valid (gunakan format YYYY-MM-DD, DD/MM/YYYY, atau DD-MM-YYYY).";
                } elseif ($dobNormalized > now()->toDateString()) {
                    $errors[] = 'Tanggal lahir tidak boleh di masa depan.';
                    $dobNormalized = null;
                }
            }

            // --- FASE 4: Nomor HP (opsional, tapi divalidasi bila diisi) ---
            // Excel sering mengubah nomor menjadi notasi ilmiah (6.28123E+11)
            // atau menambahkan +62/0/spasi/strip. Semua dinormalisasi ke
            // digit saja, lalu disimpan dalam format 08xxxxxxxxxx.
            $phoneNormalized = null;
            if (trim($phone) !== '') {
                $phoneNormalized = $this->normalizePhone($phone);
                if ($phoneNormalized === null) {
                    $errors[] = "Nomor HP '{$phone}' tidak valid. Gunakan 10-15 digit angka, contoh 081234567890.";
                }
            }

            if (empty($errors)) {
                $seenNis[$nis] = $lineNumber;
                $valid[] = [
                    'line' => $lineNumber,
                    'nis' => $nis,
                    'name' => $nama,
                    'class_id' => $classId,
                    'class_name' => $classes->get(mb_strtolower(trim($kelasName)))->name,
                    'date_of_birth' => $dobNormalized,
                    'phone' => $phoneNormalized,
                ];
            } else {
                $invalid[] = ['line' => $lineNumber, 'nis' => $nis, 'name' => $nama, 'errors' => $errors];
            }
        }

        return [
            'valid' => $valid,
            'invalid' => $invalid,
            'summary' => [
                'total' => count($rows),
                'valid' => count($valid),
                'invalid' => count($invalid),
            ],
        ];
    }

    /**
     * Commit baris valid ke DB secara atomic.
     *
     * @param  array<int, array<string,mixed>>  $validRows
     * @return int jumlah baris tersimpan
     */
    public function commit(array $validRows): int
    {
        return DB::transaction(function () use ($validRows) {
            $saved = 0;
            foreach ($validRows as $row) {
                // Defensif: NIS selalu dicek ulang tepat sebelum simpan untuk
                // menutup celah race condition (dua import bersamaan).
                if (Student::where('nis', $row['nis'])->exists()) {
                    continue;
                }

                // SEC (mass assignment): status & wallet_balance tidak lewat
                // create(); set eksplisit. Siswa baru selalu 'active' & saldo 0.
                $student = new Student();
                $student->nis = $row['nis'];
                $student->name = $row['name'];
                $student->class_id = $row['class_id'];
                $student->date_of_birth = $row['date_of_birth'];
                $student->phone = $row['phone'] ?? null;
                $student->wallet_balance = 0;
                $student->status = 'active';
                $student->save();

                $saved++;
            }

            return $saved;
        });
    }

    /**
     * Cocokkan header file dengan field internal. Aman terhadap urutan/spasi/case.
     *
     * @param  array<int, mixed>  $header
     * @return array<string, int>
     */
    private function mapHeaders(array $header): array
    {
        $map = [];
        foreach ($header as $index => $cell) {
            $key = mb_strtolower(trim((string) $cell));
            $key = str_replace(['_', '-'], ' ', $key);
            $key = preg_replace('/\s+/', ' ', $key);

            // Normalisasi sinonim kolom yang umum dipakai admin.
            $aliases = [
                'nis' => 'nis',
                'nomor induk siswa' => 'nis',
                'no induk' => 'nis',
                'nama' => 'nama',
                'nama lengkap' => 'nama',
                'nama siswa' => 'nama',
                'kelas' => 'kelas',
                'nama kelas' => 'kelas',
                'class' => 'kelas',
                'tanggal lahir' => 'tanggal lahir',
                'tgl lahir' => 'tanggal lahir',
                'tgllahir' => 'tanggal lahir',
                'date of birth' => 'tanggal lahir',
                'dob' => 'tanggal lahir',
                // FASE 4: nomor HP / WhatsApp untuk login Portal Orang Tua.
                'no hp' => 'no hp',
                'no. hp' => 'no hp',
                'nomor hp' => 'no hp',
                'nomor handphone' => 'no hp',
                'no handphone' => 'no hp',
                'handphone' => 'no hp',
                'hp' => 'no hp',
                'no wa' => 'no hp',
                'nomor wa' => 'no hp',
                'no whatsapp' => 'no hp',
                'whatsapp' => 'no hp',
                'wa' => 'no hp',
                'telepon' => 'no hp',
                'no telepon' => 'no hp',
                'phone' => 'no hp',
                'phone number' => 'no hp',
                'mobile' => 'no hp',
            ];

            if (isset($aliases[$key])) {
                $map[$aliases[$key]] = $index;
            }
        }

        return $map;
    }

    /**
     * FASE 4: normalisasi nomor HP/WhatsApp ke digit saja (format 08...).
     *
     * Menangani bentuk yang sering muncul dari Excel & isian manual:
     *   +62 812-3456-7890  → 081234567890
     *   6281234567890      → 081234567890
     *   0812 3456 7890     → 081234567890
     *   6.28123E+11        → null (notasi ilmiah kehilangan digit, tolak)
     *
     * Mengembalikan null bila hasil bukan nomor HP Indonesia yang wajar.
     */
    private function normalizePhone(mixed $value): ?string
    {
        $raw = trim((string) $value);

        // Notasi ilmiah dari Excel: digit aslinya sudah hilang, tidak bisa dipulihkan.
        if (preg_match('/^\d+([.,]\d+)?[eE]\+?\d+$/', $raw)) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $raw);

        // Buang kode negara Indonesia bila ada.
        if (str_starts_with($digits, '62')) {
            $digits = '0' . substr($digits, 2);
        } elseif (str_starts_with($digits, '8')) {
            // Nomor ditulis tanpa 0 di depan (umum di ekspor spreadsheet).
            $digits = '0' . $digits;
        }

        // Nomor HP Indonesia: 08 + 8-12 digit → total 10-14 digit.
        if (! preg_match('/^08\d{8,12}$/', $digits)) {
            return null;
        }

        return $digits;
    }

    /**
     * Normalisasi tanggal dari beberapa format umum ke Y-m-d.
     */
    private function normalizeDate(string $value): ?string
    {
        $value = trim($value);
        $formats = ['Y-m-d', 'd/m/Y', 'd-m-Y', 'd.m.Y', 'Y/m/d'];

        foreach ($formats as $format) {
            $dt = \DateTimeImmutable::createFromFormat('!' . $format, $value);
            if ($dt && $dt->format($format) === $value) {
                return $dt->format('Y-m-d');
            }
        }

        // Terakhir: coba parser longgar (misal "17 October 2015").
        try {
            return (new \DateTimeImmutable($value))->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Baca CSV dengan deteksi delimiter (koma / titik-koma / tab).
     *
     * @return array<int, array<int, mixed>>
     */
    private function readCsv(string $path): array
    {
        $reader = new CsvReader();
        $reader->setInputEncoding('UTF-8');
        $reader->setReadDataOnly(true);

        // Deteksi delimiter dari baris pertama.
        $sample = @file_get_contents($path, false, null, 0, 4096) ?: '';
        $firstLine = strtok($sample, "\n");
        $delimiter = ',';
        if ($firstLine !== false) {
            $counts = [
                ',' => substr_count($firstLine, ','),
                ';' => substr_count($firstLine, ';'),
                "\t" => substr_count($firstLine, "\t"),
            ];
            arsort($counts);
            $delimiter = array_key_first($counts);
        }
        $reader->setDelimiter($delimiter);

        $spreadsheet = $reader->load($path);

        return $spreadsheet->getActiveSheet()->toArray(null, true, false, false);
    }

    /**
     * Baca XLSX/XLS/ODS via PhpSpreadsheet.
     *
     * @return array<int, array<int, mixed>>
     */
    private function readSpreadsheet(string $path): array
    {
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);

        $spreadsheet = $reader->load($path);

        return $spreadsheet->getActiveSheet()->toArray(null, true, false, false);
    }
}
