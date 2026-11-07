<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * RIWAYAT PEMBAYARAN SUPPLIER.
 *
 * Sebelum ini, satu-satunya jejak "sudah dibayar" adalah kolom boolean
 * `transaction_items.is_settled`. Boolean tidak bisa menjawab: dibayar kapan,
 * oleh siapa, berapa, untuk rentang tanggal apa, dan nota mana saja.
 *
 * Tabel `supplier_settlements` menyimpan SATU BARIS PER PEMBAYARAN.
 * Setiap baris barang yang dibayar menunjuk ke pembayarannya lewat
 * `transaction_items.settlement_id`, sehingga:
 *   - nominal pembayaran bisa dicocokkan ulang dengan rincian barangnya
 *   - pembayaran bisa dicetak ulang kapan pun
 *   - kalau ada sengketa, nota penyusunnya bisa ditelusuri
 *
 * `is_settled` TIDAK dihapus. Kolom itu tetap jadi penanda cepat yang sudah
 * dipakai menu Mitra Supplier; tabel ini menambahkan detailnya, bukan
 * menggantikannya. Keduanya diisi dalam satu transaksi database.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_settlements', function (Blueprint $table) {
            $table->id();

            $table->foreignId('supplier_id')->constrained('suppliers')->restrictOnDelete();

            // Rentang tanggal yang dibayar. Disimpan apa adanya supaya bukti
            // setor bisa dicetak ulang persis seperti saat dibayarkan.
            $table->date('period_start');
            $table->date('period_end');

            // Nominal yang diserahkan ke supplier = jumlah hak supplier
            // (harga modal) dari seluruh barang yang ikut dibayar.
            $table->decimal('amount', 14, 2);

            // Jumlah baris barang & unit yang ikut terbayar, dibekukan di sini
            // supaya struk lama tidak berubah kalau data barang diedit.
            $table->unsignedInteger('items_count')->default(0);
            $table->unsignedInteger('units_count')->default(0);

            $table->string('note', 255)->nullable();

            // Siapa yang menyerahkan uang. Nullable: user bisa dihapus, dan
            // bukti pembayaran tidak boleh ikut hilang karenanya.
            $table->foreignId('settled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('settled_by_name', 120)->nullable();

            $table->timestamps();

            $table->index(['supplier_id', 'created_at']);
        });

        Schema::table('transaction_items', function (Blueprint $table) {
            // Pembayaran mana yang melunasi baris ini. Null = belum dibayar.
            $table->foreignId('settlement_id')
                ->nullable()
                ->after('is_settled')
                ->constrained('supplier_settlements')
                ->nullOnDelete();

            // Salinan waktu & pelaku, supaya baris tetap bisa dibaca tanpa join.
            $table->timestamp('settled_at')->nullable()->after('settlement_id');
            $table->foreignId('settled_by')
                ->nullable()
                ->after('settled_at')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('transaction_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('settled_by');
            $table->dropColumn('settled_at');
            $table->dropConstrainedForeignId('settlement_id');
        });

        Schema::dropIfExists('supplier_settlements');
    }
};
