<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PORTAL ORANG TUA — FASE 4 (Akses Ringkas Tanpa Registrasi)
 *
 * Menandai akun orang tua yang dibuat OTOMATIS oleh sistem saat verifikasi
 * 3 data pembanding (NIS + tanggal lahir + 4 digit terakhir No. HP) berhasil.
 *
 * Kenapa perlu penanda eksplisit (bukan menebak dari email):
 *  - Akun portal tidak punya password yang dipegang orang tua dan tidak
 *    punya email asli. Profil tidak boleh menawarkan ganti email/password.
 *  - Akun lama (hasil registrasi Fase 2) tetap bisa dibedakan sehingga
 *    migrasi data & audit tidak ambigu.
 *
 * Kolom: nullable? TIDAK. Default false supaya semua baris lama otomatis
 * dianggap akun biasa (aman, tidak mengubah perilaku akun admin/kasir).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'is_portal_account')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('is_portal_account')->default(false)->after('role');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'is_portal_account')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('is_portal_account');
            });
        }
    }
};
