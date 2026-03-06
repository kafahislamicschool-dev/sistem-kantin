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

        // Membersihkan format Rupiah (jaga-jaga dari frontend)
        $cleanAmount = preg_replace('/[^0-9]/', '', $request->total_amount);
        $payAmount = (float) $cleanAmount;

        // 3. CEK KECUKUPAN SALDO
        if ($student->wallet_balance < $payAmount) {
            return response()->json([
                'status' => 'error',
                'message' => 'Saldo Kurang! Sisa: Rp ' . number_format($student->wallet_balance, 0, ',', '.')
            ], 400);
        }

        // 🔥 FIX: CEK KETERSEDIAAN STOK (ANTI BARANG GAIB)
        foreach ($request->cart as $item) {
            $checkProduct = Product::find($item['id']);
            if (!$checkProduct) {
                return response()->json(['status' => 'error', 'message' => 'Produk tidak valid!'], 404);
            }
            if ($checkProduct->stock < $item['qty']) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Stok "' . $checkProduct->name . '" tidak cukup! Sisa di gudang cuma ' . $checkProduct->stock . ' item.'
                ], 400);
            }
        }

        // 4. EKSEKUSI TRANSAKSI (DB TRANSACTION)
        try {
            $transaction = DB::transaction(function () use ($request, $student, $payAmount) {
                
                // A. Simpan Header Transaksi
                $newTransaction = Transaction::create([
                    'invoice_code' => 'INV-' . time() . rand(100, 999),
                    'student_id'   => $student->id,
                    'cashier_id'   => Auth::id(), 
                    'total_amount' => $payAmount,
                    'status'       => 'success',
                ]);

                // B. Potong Saldo Siswa
                $oldBalance = (float) $student->wallet_balance;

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
                     // Cari datanya dulu biar dapet Harga Modal
                     $product = Product::find($item['id']);
                     $capitalPrice = $product ? $product->price_capital : 0;

                     TransactionItem::create([
                         'transaction_id'         => $newTransaction->id,
                         'product_id'             => $item['id'],
                         'qty'                    => $item['qty'], 
                         'price_at_transaction'   => $item['price'],
                         // 🔥 Nyatet Harga Modal & Subtotal ke Nota!
                         'capital_at_transaction' => $capitalPrice, 
                         'subtotal'               => $item['qty'] * $item['price']
                     ]);

                     // Potong stoknya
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