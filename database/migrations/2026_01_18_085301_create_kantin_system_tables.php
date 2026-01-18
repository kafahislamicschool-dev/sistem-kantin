<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. CLASSES (Buat Kelas & Limit dulu)
        Schema::create('classes', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g., "1 SD", "2 SD"
            $table->decimal('daily_limit_regular', 10, 2)->default(0); 
            $table->decimal('daily_limit_free_day', 10, 2)->default(0); 
            $table->timestamps();
        });

        // 2. STUDENTS (Siswa)
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade'); // Ortu
            $table->foreignId('class_id')->constrained('classes')->onDelete('cascade'); // Kelas
            
            $table->string('name');
            $table->string('nis')->unique()->nullable();
            $table->string('nfc_card_id')->unique()->nullable(); // KUNCI UTAMA
            $table->decimal('wallet_balance', 12, 2)->default(0);
            $table->string('status')->default('active'); 
            $table->timestamps();
        });

        // 3. SUPPLIERS
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
            $table->timestamps();
        });

        // 4. PRODUCTS
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->onDelete('set null');
            
            $table->string('sku')->unique(); // Barcode
            $table->string('name');
            $table->decimal('price_capital', 10, 2); // Modal
            $table->decimal('price_sell', 10, 2);    // Jual
            $table->integer('stock')->default(0);
            
            $table->string('type')->default('own_stock'); // own_stock / consignment
            $table->integer('profit_share_percent')->default(0); 
            $table->timestamps();
        });

        // 5. TRANSACTIONS (Header)
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_code')->unique();
            $table->foreignId('student_id')->constrained('students');
            $table->foreignId('cashier_id')->constrained('users'); // Kasir yg layani
            
            $table->decimal('total_amount', 10, 2);
            $table->string('status')->default('success'); // success / void
            $table->timestamps();
        });

        // 6. TRANSACTION ITEMS (Detail)
        Schema::create('transaction_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('transactions')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('products');
            
            $table->integer('qty');
            $table->decimal('price_at_transaction', 10, 2); // Harga saat beli
            $table->timestamps();
        });

        // 7. WALLET LOGS (Audit Trail - WAJIB ADA)
        Schema::create('wallet_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
            $table->string('type'); // topup, purchase, refund, adjustment
            $table->decimal('amount', 12, 2); // + atau -
            $table->decimal('last_balance', 12, 2);
            $table->decimal('new_balance', 12, 2);
            $table->string('description')->nullable();
            $table->timestamps();
        });

        // 8. TOPUPS (Integration Log)
        Schema::create('topups', function (Blueprint $table) {
            $table->id();
            $table->string('order_id')->unique();
            $table->foreignId('student_id')->constrained('students');
            $table->foreignId('parent_id')->constrained('users');
            $table->decimal('amount', 12, 2);
            $table->string('payment_method')->nullable();
            $table->string('status')->default('pending'); 
            $table->timestamps();
        });
    }

    public function down(): void
    {
        // Drop urutan terbalik biar gak error foreign key
        Schema::dropIfExists('topups');
        Schema::dropIfExists('wallet_logs');
        Schema::dropIfExists('transaction_items');
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('products');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('students');
        Schema::dropIfExists('classes');
    }
};