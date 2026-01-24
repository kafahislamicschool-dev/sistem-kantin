<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
{
    Schema::table('students', function (Blueprint $table) {
        // Kita ubah kolom user_id jadi boleh NULL
        $table->unsignedBigInteger('user_id')->nullable()->change();
    });
}

public function down()
{
    Schema::table('students', function (Blueprint $table) {
        $table->unsignedBigInteger('user_id')->nullable(false)->change();
    });
}
};
