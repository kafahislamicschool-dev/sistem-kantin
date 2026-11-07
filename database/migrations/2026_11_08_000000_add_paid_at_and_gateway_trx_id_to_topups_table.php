<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jejak waktu & bukti pembayaran gateway yang bisa diaudit.
 *
 * Kenapa perlu: status 'success' selama ini hanya tercatat di `reviewed_at`
 * dan `review_note` (teks bebas), sehingga laporan keuangan tidak bisa
 * menjawab pertanyaan sederhana: "kapan uang ini masuk?" dan "nomor transaksi
 * gateway-nya apa?" tanpa membaca teks.
 *
 * `paid_at`      : waktu kredit dilakukan server (di-set oleh service gateway).
 * `gateway_trx_id`: nomor transaksi resmi dari gateway (DOKU/Flip). Dipakai
 *                   juga sebagai dasar anti-replay, menggantikan pencocokan
 *                   pola teks pada `review_note`.
 *
 * Keduanya nullable & guarded (hasColumn) agar aman dijalankan ulang pada
 * database produksi yang sudah punya tabel topups.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('topups', function (Blueprint $table) {
            if (! Schema::hasColumn('topups', 'paid_at')) {
                $table->timestamp('paid_at')->nullable()->after('status');
            }

            if (! Schema::hasColumn('topups', 'gateway_trx_id')) {
                $table->string('gateway_trx_id', 128)->nullable()->after('gateway_request_id');
                $table->index(['payment_method', 'gateway_trx_id'], 'topups_method_trx_index');
            }
        });
    }

    public function down(): void
    {
        Schema::table('topups', function (Blueprint $table) {
            if (Schema::hasColumn('topups', 'gateway_trx_id')) {
                $table->dropIndex('topups_method_trx_index');
                $table->dropColumn('gateway_trx_id');
            }

            if (Schema::hasColumn('topups', 'paid_at')) {
                $table->dropColumn('paid_at');
            }
        });
    }
};
