<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Student;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\WalletLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PosController extends Controller
{
    /**
     * Menampilkan halaman kasir (POS)
     */
    public function index()
    {
        $products = Product::where('stock', '>', 0)->get();
        return view('pos.index', compact('products'));
    }

    /**
     * Memproses transaksi pembayaran
     */
    public function store(Request $request)
    {
        // 1. VALIDASI INPUT
        $validator = Validator::make($request->all(), [
            'nfc_card_id'  => 'required|string',
            'cart'         => 'required|array',
            'total_amount' => 'required|numeric|min:1'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validasi Gagal: ' . $validator->errors()->first()
            ], 422);
        }

        // 2. CEK DATA SISWA BERDASARKAN KARTU
        $student = Student::where('nfc_card_id', $request->nfc_card_id)->first();
        if (!$student) {
            return response()->json(['status' => 'error', 'message' => 'Kartu Tidak Dikenal!'], 404);
        }

        // 3. CEK KECUKUPAN SALDO
        if ($student->wallet_balance < $request->total_amount) {
            return response()->json([
                'status' => 'error',
                'message' => 'Saldo Kurang! Sisa: Rp ' . number_format($student->wallet_balance, 0, ',', '.')
            ], 400);
        }

        // 4. EKSEKUSI TRANSAKSI (DB TRANSACTION)
        try {
            $transaction = DB::transaction(function () use ($request, $student) {
                
                // A. Simpan Header Transaksi
                $newTransaction = Transaction::create([
                    'invoice_code' => 'INV-' . time() . rand(100, 999),
                    'student_id'   => $student->id,
                    'cashier_id'   => Auth::id(), 
                    'total_amount' => $request->total_amount,
                    'status'       => 'success',
                ]);

                // B. Potong Saldo Siswa
$oldBalance = (float) $student->wallet_balance;

// Hapus semua karakter selain angka (biar aman kalau frontend kirim format Rp atau titik)
$cleanAmount = preg_replace('/[^0-9]/', '', $request->total_amount);
$payAmount = (float) $cleanAmount;

if ($oldBalance < $payAmount) {
    throw new \Exception("Saldo tidak cukup! Saldo: $oldBalance, Tagihan: $payAmount");
}

$student->wallet_balance = $oldBalance - $payAmount;
$student->save();

// C. Catat Log (Audit Trail)
WalletLog::create([
    'student_id'   => $student->id,
    'type'         => 'debit',
    'amount'       => $payAmount,
    'last_balance' => $oldBalance,
    'new_balance'  => $student->wallet_balance,
    'description'  => 'Jajan di Kantin (Ref: ' . $newTransaction->invoice_code . ')'
]);

                // D. Simpan Detail Barang & Potong Stok
                foreach ($request->cart as $item) {
                     TransactionItem::create([
                         'transaction_id' => $newTransaction->id,
                         'product_id'     => $item['id'],
                         'qty'            => $item['qty'], 
                         'price_at_transaction' => $item['price'],
                     ]);

                     $product = Product::find($item['id']);
                     if ($product) {
                         $product->decrement('stock', $item['qty']);
                     }
                 }

                 return $newTransaction;
            });

            // 5. RESPONSE SUKSES
            return response()->json([
                'status' => 'success',
                'message' => 'Transaksi Berhasil!',
                'transaction_id' => $transaction->id, // Kirim ID untuk cetak struk
                'sisa_saldo' => $student->wallet_balance,
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Error Sistem: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Menampilkan template struk thermal untuk diprint
     */
    public function printReceipt(Transaction $transaction)
    {
        // Load relasi agar data di struk lengkap
        $transaction->load(['items.product', 'student']);
        
        return view('pos.receipt', compact('transaction'));
    }
}