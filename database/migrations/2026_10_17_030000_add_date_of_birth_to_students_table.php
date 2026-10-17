<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PORTAL ORANG TUA — FASE 1 (Data Foundation)
 *
 * Menambahkan `date_of_birth` (tanggal lahir) pada tabel `students`.
 *
 * Kenapa perlu:
 *  - Tanggal lahir dipakai sebagai faktor verifikasi kedua pada alur klaim
 *    akun orang tua (Fase 2): ortu memasukkan NIS + tanggal lahir anak.
 *    Kombinasi ini praktis tidak bisa ditebak dari luar (NIS saja tidak cukup).
 *
 * Catatan keamanan:
 *  - Kolom NULLABLE, karena data siswa lama (PPDB/import sebelumnya) belum punya
 *    tanggal lahir. Siswa tanpa tanggal lahir TIDAK bisa diklaim sampai admin
 *    melengkapinya (fail-closed di sisi klaim).
 *  - Unique constraint `nis` adalah UNIQUE biasa pada kolom nullable. Di MySQL,
 *    banyak baris dengan nilai NULL diperbolehkan (NULL != NULL), sehingga siswa
 *    tanpa NIS tetap aman. Alur klaim mewajibkan NIS terisi.
 *  - Index komposit (nis, date_of_birth) mempercepat pencarian klaim tanpa
 *    tabel penuh; tidak mengubah constraint unique yang sudah ada.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            if (! Schema::hasColumn('students', 'date_of_birth')) {
                $table->date('date_of_birth')->nullable()->after('name');
            }
        });

        // Index komposit untuk lookup klaim ortu (nis + tanggal lahir).
        // Dipisah agar bisa di-guard hasIndex di kedua driver (MySQL/SQLite).
        Schema::table('students', function (Blueprint $table) {
            $table->index(['nis', 'date_of_birth'], 'students_nis_dob_index');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropIndex('students_nis_dob_index');

            if (Schema::hasColumn('students', 'date_of_birth')) {
                $table->dropColumn('date_of_birth');
            }
        });
    }
};
