<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menyimpan `Request-Id` (UUID) yang kita kirim ke DOKU saat membuat tagihan.
 *
 * Kenapa perlu: Check Status DOKU (GET /orders/v1/status/{id}) menerima
 * `order.invoice_number` ATAU `Request-Id`. Praktiknya `invoice_number` kita
 * dibalas 404 `data_not_found`, sehingga satu-satunya kunci yang bisa dipakai
 * adalah Request-Id. Sebelum ini UUID tersebut dibuat acak lalu dibuang,
 * sehingga verifikasi pembayaran SELALU gagal dan saldo tidak pernah masuk.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('topups', function (Blueprint $table) {
            $table->string('gateway_request_id', 64)->nullable()->after('gateway_session_id');
        });
    }

    public function down(): void
    {
        Schema::table('topups', function (Blueprint $table) {
            $table->dropColumn('gateway_request_id');
        });
    }
};
