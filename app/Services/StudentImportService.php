<?php

namespace App\Services;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\WalletLog;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Csv as CsvReader;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * PORTAL ORANG TUA — Bulk Import Siswa (CSV & XLSX)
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
 *
 * KOLOM YANG DIDUKUNG:
 *  - nis (wajib), nama (wajib), kelas (wajib)
 *  - tanggal lahir, no hp (orang tua), nfc, saldo awal, email (opsional)
 *  - Kolom di luar daftar ini DILAPORKAN sebagai "tidak dikenal" dan tidak
 *    pernah dibuang diam-diam — admin harus tahu datanya tidak masuk.
 */
class StudentImportService
{
    /** Batas maksimum baris data yang diproses (guard memori/DoS). */
    public const MAX_ROWS = 5000;

    /** Maksimum ukuran file (bytes) — 5 MB, selaras dengan validasi controller. */
    public const MAX_FILE_BYTES = 5 * 1024 * 1024;

    /**
     * Semua kolom yang dikenali. Urutan header di file bebas — pencocokan
     * dilakukan by-name, bukan by-position.
     */
    public const EXPECTED_HEADERS = [
        'nis', 'nama', 'kelas', 'tanggal lahir', 'no hp', 'nfc', 'saldo awal', 'email',
    ];

    /**
     * Kolom yang WAJIB ada di header file. Sisanya opsional.
     *
     * Hanya NIS + Nama: data lain punya konsekuensi bila salah (saldo =
     * uang sungguhan, HP = kunci login ortu), jadi baris dengan kolom
     * opsional kosong tetap boleh masuk — tetapi dilaporkan di preview.
     */
    public const REQUIRED_HEADERS = ['nis', 'nama'];

    /**
     * Batas saldo awal yang diterima saat import.
     * Selaras dengan StudentController@store (0 - 10.000.000).
     */
    public const MAX_INITIAL_BALANCE = 10000000;

    /**
     * Parse file (CSV/XLSX) menjadi array baris mentah (associative).
     *
     * @return array{rows: array<int, array<string,string>>, header_map: array<string,int>, unknown_headers: array<int,string>, error: string|null}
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

            return ['rows' => [], 'header_map' => [], 'unknown_headers' => [], 'error' => 'File tidak bisa dibaca. Pastikan format CSV/XLSX benar dan tidak rusak.'];
        }

        // Buang baris kosong sepenuhnya.
        $sheetRows = array_values(array_filter($sheetRows, function ($row) {
            return is_array($row) && trim(implode('', array_map('strval', $row))) !== '';
        }));

        if (empty($sheetRows)) {
            return ['rows' => [], 'header_map' => [], 'unknown_headers' => [], 'error' => 'File kosong atau tidak ada baris data.'];
        }

        $header = array_shift($sheetRows);
        $headerMap = $this->mapHeaders($header);

        // Kolom yang TIDAK dikenali. Dulu dibuang diam-diam sehingga admin
        // mengira saldo awal / nomor NFC ikut masuk padahal tidak.
        $unknownHeaders = [];
        foreach ($header as $cell) {
            $label = trim((string) $cell);
            if ($label === '') {
                continue;
            }
            if ($this->recognizeHeader($label) === null) {
                $unknownHeaders[] = $label;
            }
        }

        if (! isset($headerMap['nis']) || ! isset($headerMap['nama'])) {
            return [
                'rows' => [],
                'header_map' => [],
                'unknown_headers' => $unknownHeaders,
                'error' => 'Header wajib memuat kolom "nis" dan "nama". Header terdeteksi: ' . implode(', ', array_map('strval', $header)),
            ];
        }

        if (count($sheetRows) > self::MAX_ROWS) {
            return [
                'rows' => [],
                'header_map' => [],
                'unknown_headers' => $unknownHeaders,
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

        return ['rows' => $rows, 'header_map' => $headerMap, 'unknown_headers' => $unknownHeaders, 'error' => null];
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

        // NIS & NFC yang sudah ada di DB → set untuk cek duplikat cepat
        // (tanpa query per baris; import 5000 baris tetap ringan).
        $existingNis = Student::query()->whereNotNull('nis')->pluck('nis')
            ->map(fn ($v) => (string) $v)->flip()->all();
        $existingNfc = Student::query()->whereNotNull('nfc_card_id')->pluck('nfc_card_id')
            ->map(fn ($v) => mb_strtoupper(trim((string) $v)))->flip()->all();

        $valid = [];
        $invalid = [];
        $seenNis = []; // deteksi duplikat DI DALAM file itu sendiri
        $seenNfc = [];

        foreach ($rows as $i => $row) {
            $lineNumber = $i + 2; // +1 header, +1 karena baris manusia mulai dari 1
            $errors = [];
            $warnings = [];

            $nis       = trim((string) ($row['nis'] ?? ''));
            $nama      = trim((string) ($row['nama'] ?? ''));
            $kelasName = trim((string) ($row['kelas'] ?? ''));
            $dob       = trim((string) ($row['tanggal lahir'] ?? ''));
            $phone     = trim((string) ($row['no hp'] ?? ''));
            $nfc       = trim((string) ($row['nfc'] ?? ''));
            $saldoRaw  = trim((string) ($row['saldo awal'] ?? ''));
            $email     = trim((string) ($row['email'] ?? ''));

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
                    $errors[] = "Tanggal lahir '{$dob}' tidak valid. Gunakan format YYYY-MM-DD, DD/MM/YYYY, atau DD-MM-YYYY (sel Excel bertipe tanggal juga diterima).";
                } elseif ($dobNormalized > now()->toDateString()) {
                    $errors[] = 'Tanggal lahir tidak boleh di masa depan.';
                    $dobNormalized = null;
                }
            }

            // --- Nomor HP ORANG TUA (opsional, divalidasi bila diisi) ---
            // Excel sering mengubah nomor menjadi notasi ilmiah (6.28123E+11)
            // atau menambahkan +62/0/spasi/strip. Semua dinormalisasi ke
            // digit saja, lalu disimpan dalam format 08xxxxxxxxxx.
            $phoneNormalized = null;
            if ($phone !== '') {
                $phoneNormalized = $this->normalizePhone($phone);
                if ($phoneNormalized === null) {
                    $errors[] = "Nomor HP '{$phone}' tidak valid. Gunakan 10-15 digit angka, contoh 081234567890.";
                }
            } else {
                // Bukan error: siswa tetap boleh diimport. Tapi tanpa nomor HP,
                // orang tua TIDAK bisa masuk Portal Orang Tua sama sekali.
                $warnings[] = 'Tanpa nomor HP orang tua — akun portal tidak bisa dibuat, jadi orang tua belum bisa login.';
            }

            // --- Nomor kartu NFC (opsional) ---
            // SEC: hanya hex 8-20 karakter, dan tidak boleh dipakai siswa lain.
            // Nomor NFC adalah identitas kartu fisik: duplikat = satu kartu
            // bisa memotong saldo dua siswa, jadi ini ditolak keras.
            $nfcNormalized = null;
            if ($nfc !== '') {
                $nfcUpper = mb_strtoupper($nfc);
                if (! preg_match('/^[A-F0-9]{8,20}$/', $nfcUpper)) {
                    $errors[] = "Nomor NFC '{$nfc}' tidak valid (harus kode hex 8-20 karakter, contoh E28069150000401B).";
                } elseif (isset($seenNfc[$nfcUpper])) {
                    $errors[] = "Nomor NFC '$nfcUpper' duplikat di dalam file (baris {$seenNfc[$nfcUpper]}).";
                } elseif (isset($existingNfc[$nfcUpper])) {
                    $errors[] = "Nomor NFC '$nfcUpper' sudah dipakai siswa lain.";
                } else {
                    $nfcNormalized = $nfcUpper;
                }
            }

            // --- Saldo awal (opsional) ---
            // SEC: ini UANG. Batas 0 s/d 10 juta, hanya digit (pemisah ribuan
            // dibuang), dan setiap penulisan dicatat ke WalletLog.
            $saldoNormalized = null;
            if ($saldoRaw !== '') {
                $saldoNormalized = $this->normalizeMoney($saldoRaw);
                if ($saldoNormalized === null) {
                    $errors[] = "Saldo awal '{$saldoRaw}' tidak valid. Isi angka 0 - " . number_format(self::MAX_INITIAL_BALANCE, 0, ',', '.') . '.';
                } elseif ($saldoNormalized > self::MAX_INITIAL_BALANCE) {
                    $errors[] = 'Saldo awal melebihi batas Rp ' . number_format(self::MAX_INITIAL_BALANCE, 0, ',', '.') . '.';
                    $saldoNormalized = null;
                }
            }

            // --- Email siswa (opsional) ---
            $emailNormalized = null;
            if ($email !== '') {
                if (! filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 255) {
                    $errors[] = "Email '{$email}' tidak valid.";
                } else {
                    $emailNormalized = $email;
                }
            }

            if (empty($errors)) {
                $seenNis[$nis] = $lineNumber;
                if ($nfcNormalized !== null) {
                    $seenNfc[$nfcNormalized] = $lineNumber;
                }

                $valid[] = [
                    'line' => $lineNumber,
                    'nis' => $nis,
                    'name' => $nama,
                    'class_id' => $classId,
                    'class_name' => $classes->get(mb_strtolower(trim($kelasName)))->name,
                    'date_of_birth' => $dobNormalized,
                    'phone' => $phoneNormalized,
                    'nfc_card_id' => $nfcNormalized,
                    'initial_balance' => $saldoNormalized,
                    'email' => $emailNormalized,
                    'warnings' => $warnings,
                ];
            } else {
                $invalid[] = [
                    'line' => $lineNumber,
                    'nis' => $nis,
                    'name' => $nama,
                    'errors' => $errors,
                ];
            }
        }

        $totalBalance = 0;
        $withWarnings = 0;
        $withoutPhone = 0;
        $withNfc = 0;
        $withBalance = 0;
        foreach ($valid as $v) {
            $amount = (float) ($v['initial_balance'] ?? 0);
            $totalBalance += $amount;
            if ($amount > 0) {
                $withBalance++;
            }
            if (! empty($v['nfc_card_id'])) {
                $withNfc++;
            }
            if (! empty($v['warnings'])) {
                $withWarnings++;
            }
            if (empty($v['phone'])) {
                $withoutPhone++;
            }
        }

        return [
            'valid' => $valid,
            'invalid' => $invalid,
            'summary' => [
                'total' => count($rows),
                'valid' => count($valid),
                'invalid' => count($invalid),
                'with_nfc' => $withNfc,
                'with_balance' => $withBalance,
                'total_balance' => $totalBalance,
                'without_phone' => $withoutPhone,
                'with_warnings' => $withWarnings,
            ],
        ];
    }

    /**
     * Commit baris valid ke DB secara atomic.
     *
     * Saldo awal ikut ditulis, TAPI selalu lewat dua jalur audit:
     *   1. WalletLog  → riwayat saldo siswa (yang dilihat ortu & admin)
     *   2. activity_logs (ActivityLogger::recordMoney) → jejak pelaku
     * Tanpa keduanya, saldo bisa muncul tanpa asal-usul.
     *
     * @param  array<int, array<string,mixed>>  $validRows
     * @return array{saved:int, skipped:int, balance_total:float}
     */
    public function commit(array $validRows): array
    {
        return DB::transaction(function () use ($validRows) {
            $saved = 0;
            $skipped = 0;
            $balanceTotal = 0.0;

            foreach ($validRows as $row) {
                // Defensif: NIS & NFC selalu dicek ulang tepat sebelum simpan
                // untuk menutup celah race condition (dua import bersamaan).
                if (Student::where('nis', $row['nis'])->exists()) {
                    $skipped++;
                    continue;
                }

                $nfc = $row['nfc_card_id'] ?? null;
                if ($nfc !== null && Student::where('nfc_card_id', $nfc)->exists()) {
                    $skipped++;
                    continue;
                }

                // SEC (mass assignment): status & wallet_balance tidak lewat
                // create(); set eksplisit. Siswa baru selalu 'active'.
                $student = new Student();
                $student->nis = $row['nis'];
                $student->name = $row['name'];
                $student->class_id = $row['class_id'];
                $student->date_of_birth = $row['date_of_birth'];
                $student->phone = $row['phone'] ?? null;
                $student->nfc_card_id = $nfc;
                $student->email = $row['email'] ?? null;
                $student->wallet_balance = 0;
                $student->status = 'active';
                $student->save();

                $initial = (float) ($row['initial_balance'] ?? 0);
                if ($initial > 0) {
                    $student->wallet_balance = $initial;
                    $student->save();

                    WalletLog::create([
                        'student_id' => $student->id,
                        'type' => 'topup',
                        'amount' => $initial,
                        'last_balance' => 0,
                        'new_balance' => $initial,
                        'description' => 'Saldo awal dari import data siswa',
                    ]);

                    \App\Services\ActivityLogger::recordMoney(
                        'wallet_adjust',
                        $student,
                        $initial,
                        0,
                        $initial,
                        [
                            'description' => 'Saldo awal dari import data siswa',
                            'payment_method' => 'import',
                        ]
                    );

                    $balanceTotal += $initial;
                }

                $saved++;
            }

            return ['saved' => $saved, 'skipped' => $skipped, 'balance_total' => $balanceTotal];
        });
    }

    /**
     * Kenali satu sel header → nama field internal, atau null bila asing.
     * Dipakai baik oleh mapHeaders() maupun deteksi kolom tak dikenal.
     */
    private function recognizeHeader(string $cell): ?string
    {
        $key = mb_strtolower(trim($cell));
        $key = str_replace(['_', '-', '.'], ' ', $key);
        $key = preg_replace('/\s+/', ' ', $key);
        $key = trim($key);

        // Normalisasi sinonim kolom yang umum dipakai admin.
        $aliases = [
            // --- NIS ---
            'nis' => 'nis',
            'nomor induk siswa' => 'nis',
            'nomor induk' => 'nis',
            'no induk' => 'nis',
            'nomor induk siswa nasional' => 'nis',
            'n i s' => 'nis',
            'nim' => 'nis',

            // --- Nama ---
            'nama' => 'nama',
            'nama lengkap' => 'nama',
            'nama siswa' => 'nama',
            'nama murid' => 'nama',
            'name' => 'nama',

            // --- Kelas ---
            'kelas' => 'kelas',
            'nama kelas' => 'kelas',
            'class' => 'kelas',
            'rombel' => 'kelas',
            'tingkat' => 'kelas',

            // --- Tanggal lahir ---
            'tanggal lahir' => 'tanggal lahir',
            'tgl lahir' => 'tanggal lahir',
            'tgllahir' => 'tanggal lahir',
            'tanggal lahir siswa' => 'tanggal lahir',
            'date of birth' => 'tanggal lahir',
            'birth date' => 'tanggal lahir',
            'dob' => 'tanggal lahir',

            // --- Nomor HP / WhatsApp ORANG TUA ---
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
            'nomor whatsapp' => 'no hp',
            'whatsapp' => 'no hp',
            'wa' => 'no hp',
            'telepon' => 'no hp',
            'no telepon' => 'no hp',
            'nomor telepon' => 'no hp',
            'phone' => 'no hp',
            'phone number' => 'no hp',
            'mobile' => 'no hp',
            'no hp orang tua' => 'no hp',
            'no hp ortu' => 'no hp',
            'hp orang tua' => 'no hp',
            'hp ortu' => 'no hp',
            'kontak orang tua' => 'no hp',
            'kontak ortu' => 'no hp',

            // --- Kartu NFC ---
            'nfc' => 'nfc',
            'no nfc' => 'nfc',
            'nomor nfc' => 'nfc',
            'nfc card' => 'nfc',
            'nfc card id' => 'nfc',
            'nomor kartu' => 'nfc',
            'no kartu' => 'nfc',
            'kartu nfc' => 'nfc',
            'id kartu' => 'nfc',
            'card id' => 'nfc',
            'rfid' => 'nfc',
            'uid' => 'nfc',

            // --- Saldo awal ---
            'saldo awal' => 'saldo awal',
            'saldo' => 'saldo awal',
            'initial balance' => 'saldo awal',
            'saldo registrasi' => 'saldo awal',
            'deposit awal' => 'saldo awal',

            // --- Email siswa ---
            'email' => 'email',
            'e mail' => 'email',
            'alamat email' => 'email',
            'email siswa' => 'email',
        ];

        return $aliases[$key] ?? null;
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
            $field = $this->recognizeHeader((string) $cell);
            if ($field !== null) {
                $map[$field] = $index;
            }
        }

        return $map;
    }

    /**
     * Normalisasi nomor HP/WhatsApp ke digit saja (format 08...).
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
     * Normalisasi nilai uang menjadi float.
     *
     * Menerima "50000", "50.000", "50,000", "Rp 50.000", "50000.00".
     * Menolak nilai negatif dan nilai yang mengandung karakter aneh.
     */
    private function normalizeMoney(mixed $value): ?float
    {
        $raw = trim((string) $value);
        if ($raw === '') {
            return null;
        }

        // Notasi ilmiah dari Excel tidak bisa dipulihkan dengan aman.
        if (preg_match('/[eE]\+?\d+$/', $raw)) {
            return null;
        }

        // Buang prefix mata uang & spasi.
        $clean = preg_replace('/[Rr][Pp]\.?\s*/', '', $raw);
        $clean = str_replace(' ', '', (string) $clean);

        // Hanya angka, titik, koma, dan tanda minus yang diizinkan.
        if (! preg_match('/^-?[\d.,]+$/', $clean)) {
            return null;
        }

        // Format Indonesia: titik = pemisah ribuan, koma = desimal.
        // Format Inggris: koma = ribuan, titik = desimal.
        // Heuristik: pemisah yang muncul TERAKHIR dan diikuti 1-2 digit
        // dianggap desimal; sisanya pemisah ribuan.
        $lastComma = strrpos($clean, ',');
        $lastDot = strrpos($clean, '.');

        if ($lastComma !== false && $lastDot !== false) {
            if ($lastComma > $lastDot) {
                // 1.234,56 → Indonesia
                $clean = str_replace('.', '', $clean);
                $clean = str_replace(',', '.', $clean);
            } else {
                // 1,234.56 → Inggris
                $clean = str_replace(',', '', $clean);
            }
        } elseif ($lastComma !== false) {
            $decimals = strlen($clean) - $lastComma - 1;
            $clean = ($decimals === 1 || $decimals === 2)
                ? str_replace(',', '.', $clean)
                : str_replace(',', '', $clean);
        } elseif ($lastDot !== false) {
            $decimals = strlen($clean) - $lastDot - 1;
            // "50.000" → 50000 (ribuan), "50000.00" → 50000.00 (desimal)
            if ($decimals === 3 || $decimals === 0) {
                $clean = str_replace('.', '', $clean);
            }
        }

        if (! is_numeric($clean)) {
            return null;
        }

        $amount = (float) $clean;

        if ($amount < 0) {
            return null;
        }

        return round($amount, 2);
    }

    /**
     * Normalisasi tanggal dari beberapa format umum ke Y-m-d.
     *
     * Termasuk SERIAL NUMBER Excel: bila admin mengetik tanggal di Excel,
     * sel bertipe tanggal tersimpan sebagai angka (mis. 42233 untuk
     * 2015-08-17), bukan teks. Dulu angka ini ditolak sehingga import
     * XLSX praktis tidak bisa dipakai.
     */
    private function normalizeDate(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        // --- Serial number Excel ---
        // Rentang wajar: 1 (1900-01-01) s/d 2958465 (9999-12-31).
        // Nilai di luar itu bukan tanggal Excel yang masuk akal.
        if (preg_match('/^\d+(\.\d+)?$/', $value)) {
            $serial = (float) $value;
            if ($serial >= 1 && $serial <= 2958465) {
                try {
                    $dt = ExcelDate::excelToDateTimeObject($serial);

                    // Excel punya bug 1900 leap year; PhpSpreadsheet sudah
                    // mengoreksinya, tapi tetap sanity-check hasilnya.
                    $year = (int) $dt->format('Y');
                    if ($year >= 1900 && $year <= 2100) {
                        return $dt->format('Y-m-d');
                    }
                } catch (\Throwable $e) {
                    // jatuh ke parser teks di bawah
                }
            }
        }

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
