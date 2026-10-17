<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PORTAL ORANG TUA — FASE 2 (Auth Claim Flow)
 *
 * Tabel `parent_claim_logs`: audit log SEMUA percobaan klaim akun orang tua
 * (sukses maupun gagal), termasuk alasan gagal, IP, dan user agent.
 *
 * Kenapa penting:
 *  - Investigasi setelah insiden (siapa mencoba NIS apa, dari IP mana).
 *  - Deteksi pola brute force (banyak percobaan gagal pada NIS yang sama).
 *  - Tidak menyimpan data sensitif (tanggal lahir mentah tidak dicatat).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parent_claim_logs', function (Blueprint $table) {
            $table->id();

            // NIS yang dicoba diklaim (string, bukan FK, karena bisa jadi
            // NIS tidak ada di DB — tetap ingin dicatat untuk audit).
            $table->string('nis')->nullable();

            // ID siswa bila NIS ditemukan (nullable untuk NIS tak dikenal).
            $table->foreignId('student_id')->nullable()->constrained('students')->nullOnDelete();

            // ID user parent yang berhasil dibuat (nullable bila gagal).
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();

            // Hasil: 'success' | 'failed'
            $table->string('status');

            // Alasan kegagalan (mis. 'nis_not_found', 'dob_mismatch',
            // 'already_claimed', 'inactive_student', 'incomplete_data', 'rate_limited').
            $table->string('reason')->nullable();

            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 512)->nullable();

            $table->timestamps();

            // Index untuk query audit & deteksi bruteforce.
            $table->index(['nis', 'created_at']);
            $table->index(['status', 'created_at']);
            $table->index('ip_address');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parent_claim_logs');
    }
};
