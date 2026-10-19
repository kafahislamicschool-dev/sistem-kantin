<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menyimpan URL halaman bayar gateway (iPaymu/Espay) agar ortu bisa kembali
 * ke QRIS/VA yang SAMA tanpa membuat transaksi baru.
 *
 * Sebelum ini URL pembayaran hanya dikirim sekali ke browser lalu dibuang,
 * sehingga saat ortu menekan "kembali" tagihannya tidak bisa dibuka lagi
 * padahal transaksinya masih hidup di sisi gateway.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('topups', function (Blueprint $table) {
            // 2048 cukup untuk URL iPaymu + token query-nya.
            $table->string('payment_url', 2048)->nullable()->after('status');
            $table->string('gateway_session_id', 255)->nullable()->after('payment_url');
        });
    }

    public function down(): void
    {
        Schema::table('topups', function (Blueprint $table) {
            $table->dropColumn(['payment_url', 'gateway_session_id']);
        });
    }
};
