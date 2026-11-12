<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jejak channel pembayaran DOKU per transaksi.
 *
 * Kenapa perlu: satu akun merchant DOKU melayani banyak channel sekaligus
 * (VA BCA, VA BNI, VA Mandiri, QRIS, e-wallet, kartu). Selama ini respons
 * Check Status hanya menyimpan status/nominal, sehingga pertanyaan seperti
 * "siswa bilang bayar lewat BCA tapi saldo tidak masuk" TIDAK BISA dijawab
 * dari database — kita tidak tahu channel apa yang dipakai.
 *
 * Padahal DOKU mengirimkannya lengkap:
 *   service.id            → VIRTUAL_ACCOUNT / QRIS / EMONEY ...
 *   acquirer.id|name      → BANK_BCA / BANK_MANDIRI / ...
 *   channel.id            → VIRTUAL_ACCOUNT_BANK_BCA ...
 *   virtual_account_info.virtual_account_number → nomor VA yang harus dibayar
 *
 * Keduanya nullable dan guarded (hasColumn) agar aman dijalankan ulang pada
 * database produksi yang sudah punya tabel topups.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('topups', function (Blueprint $table) {
            if (! Schema::hasColumn('topups', 'gateway_channel')) {
                // Identitas channel apa adanya dari gateway, mis.
                // "VIRTUAL_ACCOUNT_BANK_BCA". Disimpan mentah agar tidak ada
                // pemetaan lokal yang bisa salah tafsir.
                $table->string('gateway_channel', 64)->nullable()->after('gateway_trx_id');
            }

            if (! Schema::hasColumn('topups', 'gateway_acquirer')) {
                // Bank/penyedia di balik channel, mis. "BANK_BCA" / "Bank Mandiri".
                $table->string('gateway_acquirer', 64)->nullable()->after('gateway_channel');
            }

            if (! Schema::hasColumn('topups', 'gateway_va_number')) {
                // Nomor VA/nomor bayar yang benar-benar dibayar siswa. Berguna
                // saat rekonsiliasi dengan mutasi bank.
                $table->string('gateway_va_number', 32)->nullable()->after('gateway_acquirer');
            }
        });
    }

    public function down(): void
    {
        Schema::table('topups', function (Blueprint $table) {
            foreach (['gateway_va_number', 'gateway_acquirer', 'gateway_channel'] as $column) {
                if (Schema::hasColumn('topups', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
