<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('transaction_items', function (Blueprint $table) {
            // Nambahin kolom harga modal saat transaksi terjadi
            $table->decimal('capital_at_transaction', 10, 2)->default(0)->after('price_at_transaction');
            
            // Kolom ini (opsional) buat nyatet total (qty * harga jual) biar gampang ditarik ke laporan
            $table->decimal('subtotal', 12, 2)->default(0)->after('capital_at_transaction');
        });
    }

    public function down()
    {
        Schema::table('transaction_items', function (Blueprint $table) {
            $table->dropColumn(['capital_at_transaction', 'subtotal']);
        });
    }
};