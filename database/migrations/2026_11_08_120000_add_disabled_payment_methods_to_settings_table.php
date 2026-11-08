<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Toggle aktif/nonaktif metode pembayaran topup (Doku & transfer manual).
 *
 * Kenapa disimpan sebagai JSON array, bukan kolom boolean per metode:
 * jumlah metode pembayaran tidak tetap (Doku + manual sekarang; bisa jadi 3,
 * 4, atau 5 nanti). Kolom boolean `doku_enabled`, `manual_enabled`, ... akan
 * memaksa migrasi baru setiap kali metode ditambah. Satu kolom JSON berisi
 * daftar kunci metode yang DIMATIKAN tidak perlu diubah saat metode bertambah.
 *
 * Yang disimpan adalah daftar yang NONAKTIF (bukan yang aktif) supaya metode
 * yang baru ditambahkan di kode langsung berstatus AKTIF tanpa perlu
 * menambal data setting yang sudah ada.
 *
 * NULL = semua metode aktif (kondisi awal, perilaku sama seperti sebelum
 * fitur ini ada).
 *
 * Dijaga `hasColumn` agar aman dijalankan ulang pada database produksi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            if (! Schema::hasColumn('settings', 'disabled_payment_methods')) {
                $table->text('disabled_payment_methods')->nullable()->after('favicon_path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            if (Schema::hasColumn('settings', 'disabled_payment_methods')) {
                $table->dropColumn('disabled_payment_methods');
            }
        });
    }
};
