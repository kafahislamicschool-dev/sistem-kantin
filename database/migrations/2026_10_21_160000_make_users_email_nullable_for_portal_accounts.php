<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * PORTAL ORANG TUA — hapus permanen ketergantungan email.
 *
 * Login portal HANYA memakai NIS + tanggal lahir + 4 digit terakhir No. HP.
 * Sebelumnya akun portal dipaksa punya email sintetis
 * (`portal+<id>-<acak>@portal.invalid`) hanya untuk memenuhi kolom
 * `users.email` yang NOT NULL UNIQUE. Email itu tidak pernah dipakai
 * menerima surat, tetapi BOCOR ke antarmuka admin (dropdown "Orang Tua /
 * Wali" menampilkan alamat palsu tersebut).
 *
 * Perubahan:
 *  1. `users.email` dibuat nullable. MySQL mengizinkan banyak NULL pada
 *     unique index, jadi akun portal bebas tanpa email.
 *  2. Semua email `@portal.invalid` yang sudah terlanjur tersimpan
 *     dikosongkan (NULL) — dibersihkan permanen.
 *
 * Akun admin & kasir TIDAK terpengaruh: mereka tetap wajib ber-email karena
 * login staf memakai email + password.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'email')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
        });

        // Bersihkan permanen email sintetis milik akun portal.
        DB::table('users')
            ->where('is_portal_account', true)
            ->update(['email' => null]);

        DB::table('users')
            ->where('email', 'like', '%@portal.invalid')
            ->update(['email' => null]);
    }

    public function down(): void
    {
        // Kembalikan email sintetis agar kolom bisa kembali NOT NULL tanpa
        // error duplikat/NULL. Aman karena nilainya memang nilai lama.
        $rows = DB::table('users')
            ->where('is_portal_account', true)
            ->whereNull('email')
            ->get(['id']);

        foreach ($rows as $row) {
            DB::table('users')->where('id', $row->id)->update([
                'email' => 'portal+' . $row->id . '-' . Str::lower(Str::random(10)) . '@portal.invalid',
            ]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable(false)->change();
        });
    }
};
