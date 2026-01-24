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
    public function index()
    {
        $products = Product::where('stock', '>', 0)->get();
        return view('pos.index', compact('products'));
    }

    public function store(Request $request)
    {
        // 1. VALIDASI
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

        // 2. CEK SISWA
        $student = Student::where('nfc_card_id', $request->nfc_card_id)->first();
        if (!$student) {
            return response()->json(['status' => 'error', 'message' => 'Kartu Tidak Dikenal!'], 404);
        }

        // 3. CEK SALDO
        if ($student->wallet_balance < $request->total_amount) {
            return response()->json([
                'status' => 'error',
                'message' => 'Saldo Kurang! Sisa: Rp ' . number_format($student->wallet_balance, 0, ',', '.')
            ], 400);
        }

        // 4. EKSEKUSI TRANSAKSI
        try {
            DB::transaction(function () use ($request, $student) {
                
                // A. Header Transaksi
                $transaction = Transaction::create([
                    'invoice_code' => 'INV-' . time() . rand(100, 999),
                    'student_id'   => $student->id,
                    'cashier_id'   => Auth::id(), 
                    'total_amount' => $request->total_amount,
                    'status'       => 'success',
                ]);

                // B. Potong Saldo
                $oldBalance = $student->wallet_balance;
                $student->wallet_balance -= $request->total_amount;
                $student->save();

                // C. Catat Log
                WalletLog::create([
                    'student_id'   => $student->id,
                    'type'         => 'payment',
                    'amount'       => $request->total_amount,
                    'last_balance' => $oldBalance,
                    'new_balance'  => $student->wallet_balance,
                    'description'  => 'Jajan di Kantin (Ref: ' . $transaction->invoice_code . ')'
                ]);

                // D. Simpan Detail Item
                foreach ($request->cart as $item) {
                     TransactionItem::create([
                         'transaction_id' => $transaction->id,
                         'product_id'     => $item['id'],
                         'qty'            => $item['qty'], 
                         
                         // 🔥 PERBAIKAN DISINI (Ganti 'price' jadi 'price_at_transaction')
                         'price_at_transaction' => $item['price'], 
                         
                         // Kita coba kirim subtotal, kalau DB gak punya kolom ini dia bakal diabaikan (aman karena guarded=['id'])
                         'subtotal'       => $item['price'] * $item['qty'] 
                     ]);
                 }
            });

            return response()->json([
                'status' => 'success',
                'message' => 'Transaksi Berhasil!',
                'sisa_saldo' => $student->wallet_balance,
                'new_balance' => $student->wallet_balance
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Error Database: ' . $e->getMessage()
            ], 500);
        }
    }
}