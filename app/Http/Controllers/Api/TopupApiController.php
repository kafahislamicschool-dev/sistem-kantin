<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Student;
use App\Models\Topup;
use Midtrans\Config;
use Midtrans\Snap;
use Illuminate\Support\Facades\Log;

class TopupApiController extends Controller
{
    public function __construct()
    {
        // Setup konfigurasi Midtrans
        Config::$serverKey = env('MIDTRANS_SERVER_KEY');
        Config::$isProduction = env('MIDTRANS_IS_PRODUCTION', false);
        Config::$isSanitized = true;
        Config::$is3ds = true;
    }

    // 1. FUNGSI UNTUK GENERATE TOKEN (Dipanggil Aplikasi Android saat ortu klik Top Up)
    public function requestTopup(Request $request)
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'amount' => 'required|numeric|min:10000', // Minimal topup 10rb
        ]);

        $student = Student::find($request->student_id);
        
        // Bikin Order ID unik
        $orderId = 'TOPUP-' . $student->id . '-' . time();

        // Simpan transaksi status "pending" di database
        $topup = Topup::create([
            'student_id' => $student->id,
            'parent_id' => $student->parent_id ?? 1, // Fallback ke 1 kalau parent_id kosong
            'order_id' => $orderId,
            'amount' => $request->amount,
            'status' => 'pending'
        ]);

        // Kirim data ke Midtrans
        $params = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $request->amount,
            ],
            'customer_details' => [
                'first_name' => $student->name, // Nama siswa
                'email' => 'ortu@domain.com', // Opsional, bisa diganti pakai email relasi ortu kalau ada
            ]
        ];

        try {
            // Minta Snap Token dari Midtrans
            $snapToken = Snap::getSnapToken($params);
            
            return response()->json([
                'status' => 'success',
                'snap_token' => $snapToken,
                'order_id' => $orderId
            ]);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    // 2. WEBHOOK CALLBACK (Dipanggil OTOMATIS oleh Midtrans saat ortu selesai bayar)
    public function callback(Request $request)
    {
        $serverKey = env('MIDTRANS_SERVER_KEY');
        
        // Hitung signature key buat keamanan
        $hashed = hash("sha512", $request->order_id . $request->status_code . $request->gross_amount . $serverKey);
        
        if ($hashed == $request->signature_key) {
            if ($request->transaction_status == 'capture' || $request->transaction_status == 'settlement') {
                
                // Cari transaksi topup-nya
                $topup = Topup::where('order_id', $request->order_id)->first();
                
                if ($topup && $topup->status == 'pending') {
                    // 1. Ubah status jadi success
                    $topup->update(['status' => 'success']);
                    
                    // 2. Tambahkan Saldo ke Siswa (Pake nama kolom yang bener: wallet_balance)
                    $student = Student::find($topup->student_id);
                    $oldBalance = $student->wallet_balance; // Simpan saldo lama
                    
                    $student->wallet_balance += $topup->amount; // Tambah saldo baru
                    $student->save();

                    // 3. Catat di Riwayat Mutasi (Biar muncul di UI Profil Siswa)
                    \App\Models\WalletLog::create([
                        'student_id' => $student->id,
                        'type' => 'topup',
                        'amount' => $topup->amount,
                        'last_balance' => $oldBalance,
                        'new_balance' => $student->wallet_balance,
                        'description' => 'Top-Up Online (Midtrans: ' . $topup->order_id . ')'
                    ]);

                    Log::info('Topup Sukses & Saldo Masuk: ' . $request->order_id . ' untuk Siswa ID: ' . $student->id);
                }
            }
        }
        
        return response()->json(['message' => 'Callback received']);
    }
    
    // 3. FUNGSI CEK STATUS (Dipanggil Aplikasi Android untuk verifikasi akhir setelah bayar)
    public function checkStatus($order_id)
    {
        $topup = Topup::where('order_id', $order_id)->first();

        if (!$topup) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data transaksi tidak ditemukan.'
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'order_id' => $topup->order_id,
                'amount' => $topup->amount,
                'payment_status' => $topup->status, // Output: pending, success, atau failed
                'created_at' => $topup->created_at->format('Y-m-d H:i:s')
            ]
        ]);
    }
}