<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('students', function (Blueprint $table) {
            // 1. Tambah kolom phone kalau belum ada
            if (!Schema::hasColumn('students', 'phone')) {
                $table->string('phone')->nullable()->after('class_id');
            }

            // 2. Tambah kolom email kalau belum ada
            if (!Schema::hasColumn('students', 'email')) {
                $table->string('email')->nullable()->after('phone');
            }

            // 3. Ubah user_id jadi BOLEH KOSONG (Nullable)
            // Penting biar siswa baru (PPDB) bisa masuk walau belum ada akun ortu
            $table->unsignedBigInteger('user_id')->nullable()->change();
        });
    }

    public function down()
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn(['phone', 'email']);
            // Kembalikan user_id jadi wajib isi (hati-hati error kalau ada data null)
            // $table->unsignedBigInteger('user_id')->nullable(false)->change(); 
        });
    }
};