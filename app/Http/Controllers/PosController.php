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
use Carbon\Carbon; // 🔥 Wajib ada buat ngecek tanggal hari ini

class PosController extends Controller
{
    public function index()
    {
        $products = Product::where('stock', '>', 0)->get();
        return view('pos.index', compact('products'));
    }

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

        // Membersihkan format Rupiah (jaga-jaga dari frontend)
        $cleanAmount = preg_replace('/[^0-9]/', '', $request->total_amount);
        $payAmount = (float) $cleanAmount;

        // 2. CEK DATA SISWA BERDASARKAN KARTU (Sambil narik data Kelasnya)
        $student = Student::with('schoolClass')->where('nfc_card_id', $request->nfc_card_id)->first();
        if (!$student) {
            return response()->json(['status' => 'error', 'message' => 'Kartu Tidak Dikenal!'], 404);
        }

        // 3. CEK KECUKUPAN SALDO DOMPET
        if ($student->wallet_balance < $payAmount) {
            return response()->json([
                'status' => 'error',
                'message' => 'Saldo Kurang! Sisa: Rp ' . number_format($student->wallet_balance, 0, ',', '.')
            ], 400);
        }

        // 🔥 4. CEK LIMIT JAJAN HARIAN PER KELAS
        if ($student->schoolClass && $student->schoolClass->daily_limit_regular > 0) {
            $limitHarian = $student->schoolClass->daily_limit_regular;
            
            // Hitung total jajan si anak HARI INI saja
            $jajanHariIni = Transaction::where('student_id', $student->id)
                                ->where('status', 'success')
                                ->whereDate('created_at', Carbon::today())
                                ->sum('total_amount');
            
            $sisaLimit = $limitHarian - $jajanHariIni;

            // Tolak transaksi kalau tagihannya lebih gede dari sisa jatah dia hari ini
            if ($payAmount > $sisaLimit) {
                $sisaFormat = number_format(max(0, $sisaLimit), 0, ',', '.');
                return response()->json([
                    'status' => 'error',
                    'message' => 'Limit Jajan Habis! Sisa kuota jajan hari ini: Rp ' . $sisaFormat
                ], 400);
            }
        }

        // 5. CEK KETERSEDIAAN STOK (ANTI BARANG GAIB)
        foreach ($request->cart as $item) {
            $checkProduct = Product::find($item['id']);
            if (!$checkProduct) {
                return response()->json(['status' => 'error', 'message' => 'Produk tidak valid!'], 404);
            }
            if ($checkProduct->stock < $item['qty']) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Stok "' . $checkProduct->name . '" tidak cukup! Sisa: ' . $checkProduct->stock
                ], 400);
            }
        }

        // 6. EKSEKUSI TRANSAKSI KASIR (DB TRANSACTION)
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

                // D. Simpan Detail Barang, Modal, & Potong Stok
                foreach ($request->cart as $item) {
                     $product = Product::find($item['id']);
                     $capitalPrice = $product ? $product->price_capital : 0;

                     TransactionItem::create([
                         'transaction_id'         => $newTransaction->id,
                         'product_id'             => $item['id'],
                         'qty'                    => $item['qty'], 
                         'price_at_transaction'   => $item['price'],
                         'capital_at_transaction' => $capitalPrice, 
                         'subtotal'               => $item['qty'] * $item['price']
                     ]);

                     if ($product) {
                         $product->decrement('stock', $item['qty']);
                     }
                 }

                 return $newTransaction;
            });

            // 7. RESPONSE SUKSES
            return response()->json([
                'status' => 'success',
                'message' => 'Transaksi Berhasil!',
                'transaction_id' => $transaction->id, 
                'sisa_saldo' => $student->wallet_balance,
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Error Sistem: ' . $e->getMessage()
            ], 500);
        }
    }

    public function printReceipt(Transaction $transaction)
    {
        $transaction->load(['items.product', 'student']);
        return view('pos.receipt', compact('transaction'));
    }
}