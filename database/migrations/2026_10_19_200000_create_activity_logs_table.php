<?php

namespace Database\Migrations;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * TRACKING LOG — jejak aktivitas admin & ortu (append-only).
     *
     * Tidak ada kolom updated_at: baris log tidak pernah diubah. Kalau baris
     * bisa diubah, log tidak bisa dipakai sebagai bukti.
     */
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();

            // --- Pelaku (disalin, bukan hanya FK, agar tetap terbaca
            //     walau user dihapus/di-rename) ---
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_name', 120)->nullable();
            $table->string('actor_role', 30)->nullable();

            // --- Apa yang terjadi ---
            $table->string('event', 40);              // create|update|delete|topup_manual|topup_approve|...
            $table->string('subject_type', 80)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('subject_label', 191)->nullable(); // nama objek saat log ditulis

            $table->string('description', 255)->nullable();
            $table->json('changes')->nullable();      // {before:{}, after:{}}

            // --- Konteks uang (khusus topup/transaksi) ---
            $table->decimal('amount', 14, 2)->nullable();
            $table->decimal('balance_before', 14, 2)->nullable();
            $table->decimal('balance_after', 14, 2)->nullable();
            $table->string('payment_method', 40)->nullable();
            $table->string('reference', 191)->nullable();   // order_id / no. bukti transfer

            // --- Flag deteksi kecurangan ---
            $table->boolean('flag_self_family')->default(false);
            $table->boolean('flag_large_amount')->default(false);
            $table->boolean('flag_needs_review')->default(false);

            // --- Konteks teknis ---
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();

            $table->timestamp('created_at')->nullable();

            // Filter harian: periode + pelaku; dan penelusuran objek.
            $table->index(['created_at', 'actor_id']);
            $table->index(['subject_type', 'subject_id']);
            $table->index('event');
            $table->index('flag_needs_review');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
