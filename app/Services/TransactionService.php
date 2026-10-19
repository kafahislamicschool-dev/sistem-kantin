<?php

namespace App\Services;

use App\Models\Student;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\WalletLog;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Exception;

class TransactionService
{
    /**
     * Logic Utama: Proses Pembayaran
     */
    public function processTransaction(Student $student, array $items, $cashierId)
    {
        // Gunakan DB Transaction biar aman (Atomic).
        // Kalau ada error di tengah jalan, semua perubahan dibatalkan (Rollback).
        return DB::transaction(function () use ($student, $items, $cashierId) {
            
            // 1. HITUNG TOTAL BELANJA & VALIDASI STOK
            $totalAmount = 0;
            $transactionItems = [];

            foreach ($items as $item) {
                $product = Product::lockForUpdate()->find($item['product_id']); // Kunci baris database biar gak rebutan

                if (!$product) {
                    throw new Exception("Produk ID {$item['product_id']} tidak ditemukan.");
                }

                if ($product->stock < $item['qty']) {
                    throw new Exception("Stok {$product->name} kurang! Sisa: {$product->stock}");
                }

                $subtotal = $product->price_sell * $item['qty'];
                $totalAmount += $subtotal;

                // Siapkan data untuk disimpan nanti
                //
                // SEC (MEDIUM-5): `capital` WAJIB diambil dari master produk
                // pada saat transaksi terjadi (snapshot harga modal) dan ikut
                // dibawa ke TransactionItem. Sebelumnya field ini tidak
                // disiapkan di sini, sehingga kolom `capital_at_transaction`
                // selalu tersimpan 0. Akibatnya laporan laba/modal
                // (ReportController, DashboardController) menghitung modal
                // = 0 dan laba jadi menggelembung.
                $transactionItems[] = [
                    'product' => $product,
                    'qty' => $item['qty'],
                    'price' => $product->price_sell,
                    'capital' => $product->price_capital,
                    'subtotal' => $subtotal,
                ];
            }

            // 2. CEK SALDO (Cukup gak?)
            if ($student->wallet_balance < $totalAmount) {
                throw new Exception("Saldo tidak cukup! Total: $totalAmount, Saldo: {$student->wallet_balance}");
            }

            // 3. CEK LIMIT HARIAN (Limit Bertingkat & Hari Bebas)
            $this->checkDailyLimit($student, $totalAmount);

            // 4. EKSEKUSI PEMOTONGAN (Jantung Transaksi)
            
            // A. Potong Saldo Siswa
            $oldBalance = $student->wallet_balance;
            $student->wallet_balance -= $totalAmount;
            $student->save();

            // B. Kurangi Stok Produk
            foreach ($transactionItems as $data) {
                $data['product']->decrement('stock', $data['qty']);
            }

            // C. Simpan Header Transaksi
            $transaction = Transaction::create([
                'invoice_code' => 'INV-' . time() . '-' . $student->id,
                'student_id' => $student->id,
                'cashier_id' => $cashierId,
                'total_amount' => $totalAmount,
                'status' => 'success'
            ]);

            // D. Simpan Detail Item
            foreach ($transactionItems as $data) {
                TransactionItem::create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $data['product']->id,
                    'qty' => $data['qty'],
                    'price_at_transaction' => $data['price'],
                    // SEC (MEDIUM-5): snapshot harga modal SAAT transaksi.
                    // Tanpa baris ini kolom `capital_at_transaction` tersimpan 0
                    // dan semua laporan laba/modal jadi salah.
                    'capital_at_transaction' => $data['capital'],
                    'subtotal' => $data['subtotal']
                ]);
            }

            // E. Catat Log Dompet (Audit Trail)
            WalletLog::create([
                'student_id' => $student->id,
                'type' => 'purchase',
                'amount' => -$totalAmount, // Minus karena pengeluaran
                'last_balance' => $oldBalance,
                'new_balance' => $student->wallet_balance,
                'description' => 'Jajan Invoice ' . $transaction->invoice_code
            ]);

            // TRACKING LOG: pembayaran transaksi (uang keluar dari dompet).
            ActivityLogger::recordMoney(
                'pos_pay',
                $student,
                -1 * (float) $totalAmount,
                $oldBalance,
                (float) $student->wallet_balance,
                [
                    'description' => 'Pembayaran ' . $transaction->invoice_code,
                    'payment_method' => 'kantin',
                    'reference' => $transaction->invoice_code,
                ]
            );

            return $transaction;
        });
    }

    /**
     * Helper: Cek Limit Harian
     */
    private function checkDailyLimit($student, $amountToPay)
    {
        // Cek apakah hari ini Jumat? (5 = Jumat)
        // Di real app, ini bisa ambil dari config/setting database
        $isFreeDay = now()->dayOfWeekIso == 5; 

        // Ambil limit yang berlaku
        $limitRule = $isFreeDay 
            ? $student->schoolClass->daily_limit_free_day 
            : $student->schoolClass->daily_limit_regular;

        // Hitung jajan dia hari ini
        $todaySpending = Transaction::where('student_id', $student->id)
            ->whereDate('created_at', today())
            ->sum('total_amount');

        if (($todaySpending + $amountToPay) > $limitRule) {
            $sisa = $limitRule - $todaySpending;
            $statusHari = $isFreeDay ? "Hari Bebas (Jumat)" : "Hari Biasa";
            throw new Exception("Limit {$statusHari} Habis! Sisa kuota cuma: Rp " . number_format($sisa));
        }
    }
}