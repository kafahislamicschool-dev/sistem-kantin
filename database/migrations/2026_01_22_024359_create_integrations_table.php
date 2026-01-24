<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB; // <--- PENTING: Tambahkan baris ini!

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('integrations', function (Blueprint $table) {
            $table->id();
            $table->string('host')->default('127.0.0.1');
            $table->string('port')->default('3306');
            $table->string('database_name');
            $table->string('username')->default('root');
            $table->string('password')->nullable();
            $table->timestamps();
        });

        // Insert data default agar form nanti tidak kosong
        DB::table('integrations')->insert([
            'database_name' => 'db_kesiswaan',
            'created_at' => now(),
            'updated_at' => now()
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('integrations');
    }
};