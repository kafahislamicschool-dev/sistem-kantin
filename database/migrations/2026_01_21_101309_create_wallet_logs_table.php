<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // SEC/BUGFIX (MEDIUM-3): tabel wallet_logs SUDAH dibuat oleh migration
        // 2026_01_18_085301_create_kantin_system_tables.php. create() mentah di sini
        // bikin migrate:fresh gagal ("table wallet_logs already exists").
        // Buat tabel hanya jika belum ada supaya migrate:fresh sukses di DB bersih.
        if (Schema::hasTable('wallet_logs')) {
            return;
        }

        Schema::create('wallet_logs', function (Blueprint $table) {
            $table->id();
            
            // 1. Relasi ke Siswa (Wajib ada biar tau punya siapa)
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            
            // 2. Jenis Transaksi: 'credit' (Masuk/Topup) atau 'debit' (Keluar/Jajan)
            $table->string('type'); 
            
            // 3. Nominal Uang
            $table->decimal('amount', 10, 2); 
            
            // 4. Snapshot Saldo (Penting buat Audit)
            // Saldo sebelum transaksi
            $table->decimal('last_balance', 10, 2)->nullable(); 
            // Saldo sesudah transaksi
            $table->decimal('new_balance', 10, 2)->nullable();  
            
            // 5. Keterangan (Misal: "Jajan Soto", "Top Up Admin")
            $table->string('description')->nullable();
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wallet_logs');
    }
};