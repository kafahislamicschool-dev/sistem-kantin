<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('topups', function (Blueprint $table) {
            // Cek apakah kolom order_id SUDAH ADA atau belum
            if (!Schema::hasColumn('topups', 'order_id')) {
                $table->string('order_id')->nullable()->unique()->after('id');
            }
            
            // Cek apakah kolom status SUDAH ADA atau belum
            if (!Schema::hasColumn('topups', 'status')) {
                $table->string('status')->default('success')->after('amount');
            }
        });
    }

    public function down()
    {
        Schema::table('topups', function (Blueprint $table) {
            if (Schema::hasColumn('topups', 'order_id')) {
                $table->dropColumn('order_id');
            }
            if (Schema::hasColumn('topups', 'status')) {
                $table->dropColumn('status');
            }
        });
    }
};