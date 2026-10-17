<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Student;
use App\Models\Topup;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TopupApiController extends Controller
{
    public function __construct()
    {
        // Setup konfigurasi Midtrans (SEC MEDIUM-4: via config(), bukan env() runtime)
        Config::$serverKey = config('kantin.midtrans.server_key');
        Config::$isProduction = config('kantin.midtrans.is_production', false);
        Config::$isSanitized = true;
        Config::$is3ds = true;
    }

    // 1. FUNGSI UNTUK GENERATE TOKEN (Dipanggil Aplikasi Android saat ortu klik Top Up)
    //    SEC (HIGH-1): route ini kini dilindungi auth:sanctum + throttle di routes/api.php
    public function requestTopup(Request $request)
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'amount' => 'required|numeric|min:10000|max:10000000', // SEC (Tio): batas atas anti overflow
        ]);

        $student = Student::find($request->student_id);

        // SEC (Tio, 2026-10-17): OWNERSHIP WAJIB — token Sanctum hanya boleh
        // membuat topup untuk anaknya sendiri (students.user_id) atau dirinya
        // (parent_id). Tanpa ini, token ortu A dapat men-topup saldo siswa B
        // (request forgery antar akun).
        $user = $request->user();
        $ownsStudent = (int) optional($student)->user_id === (int) $user->id;
        $isSelfParent = (string) optional($student)->parent_id === (string) $user->id
            || (int) optional($student)->parent_id === (int) $user->id;
        if (! $ownsStudent && ! $isSelfParent) {
            return response()->json([
                'status' => 'error',
                'message' => 'Siswa tidak ditemukan atau bukan anak Anda.'
            ], 403);
        }

        // SEC (Tio): order_id memakai random token, bukan timestamp yang bisa
        // ditebak (order enumeration via Midtrans dashboard/cek status).
        $orderId = 'TOPUP-' . $student->id . '-' . strtoupper(\Illuminate\Support\Str::random(20));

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
        } catch (\Throwable $e) {
            // SEC (HIGH-2): detail exception Midtrans tidak dikirim ke klien
            Log::error('Midtrans Snap token gagal: ' . $e->getMessage(), ['order_id' => $orderId]);
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal membuat transaksi pembayaran. Silakan coba lagi.'
            ], 500);
        }

        // SEC (HIGH-1): record pending HANYA dibuat setelah Snap token berhasil,
        // supaya endpoint gagal/spam tidak memproduksi record pending sampah.
        Topup::create([
            'student_id' => $student->id,
            'parent_id' => $student->parent_id ?? 1, // Fallback ke 1 kalau parent_id kosong
            'order_id' => $orderId,
            'amount' => $request->amount,
            'status' => 'pending'
        ]);

        return response()->json([
            'status' => 'success',
            'snap_token' => $snapToken,
            'order_id' => $orderId
        ]);
    }

    // 2. WEBHOOK CALLBACK (Dipanggil OTOMATIS oleh Midtrans saat ortu selesai bayar)
    public function callback(Request $request)
    {
        // SEC (CRITICAL-2) — FAIL-CLOSED: tanpa server key, callback DITOLAK.
        // Dulu: hash("sha512", ... . "") dengan key kosong tetap cocok → saldo gratis.
        $serverKey = config('kantin.midtrans.server_key');
        if (empty($serverKey)) {
            Log::error('Midtrans callback DITOLAK: MIDTRANS_SERVER_KEY kosong (fail-closed).');
            return response()->json(['message' => 'Callback rejected: payment gateway not configured'], 400);
        }

        $data = $request->validate([
            'order_id' => 'required|string',
            'status_code' => 'required|string',
            'gross_amount' => 'required|numeric',
            'signature_key' => 'required|string',
            'transaction_status' => 'required|string',
        ]);

        // SEC (CRITICAL-2): verifikasi signature dengan hash_equals (constant-time)
        $hashed = hash('sha512', $data['order_id'] . $data['status_code'] . $data['gross_amount'] . $serverKey);
        if (!hash_equals($hashed, $data['signature_key'])) {
            Log::warning('Midtrans callback signature INVALID.', ['order_id' => $data['order_id']]);
            return response()->json(['message' => 'Callback rejected: invalid signature'], 403);
        }

        $topup = Topup::where('order_id', $data['order_id'])->first();
        if (!$topup) {
            Log::warning('Midtrans callback untuk order_id tidak dikenal.', ['order_id' => $data['order_id']]);
            return response()->json(['message' => 'Callback rejected: unknown order'], 404);
        }

        // SEC (Tio, 2026-10-17): payload Midtrans dipercaya untuk id transaksi
        // & student_id-nya TIDAK boleh dipercaya mentah — jika payload mengaku
        // student_id milik orang lain, TOLAK (defense in depth setelah signature
        // valid; mencegah kredit ke siswa salah bila ada bug penugasan order_id).
        $payloadStudentId = $request->input('student_id');
        if ($payloadStudentId !== null && (int) $payloadStudentId !== (int) $topup->student_id) {
            Log::warning('Midtrans callback student_id MISMATCH.', [
                'order_id' => $topup->order_id,
                'payload_student' => $payloadStudentId,
                'db_student' => $topup->student_id,
            ]);
            return response()->json(['message' => 'Callback rejected: student mismatch'], 400);
        }

        // SEC (CRITICAL-2): nominal payload WAJIB sama dengan record di DB
        if ((float) $data['gross_amount'] !== (float) $topup->amount) {
            Log::warning('Midtrans callback gross_amount MISMATCH.', [
                'order_id' => $data['order_id'],
                'payload' => $data['gross_amount'],
                'db' => (string) $topup->amount,
            ]);
            return response()->json(['message' => 'Callback rejected: amount mismatch'], 400);
        }

        // SEC (CRITICAL-2): jangan percaya payload saja — verifikasi ulang status
        // transaksi langsung ke Midtrans API (/v2/{order_id}/status). Gagal verifikasi
        // = fail-closed (saldo TIDAK ditambahkan; Midtrans akan retry callback).
        try {
            $status = Transaction::status($topup->order_id);
        } catch (\Throwable $e) {
            Log::error('Midtrans status verification GAGAL (fail-closed): ' . $e->getMessage(), [
                'order_id' => $topup->order_id,
            ]);
            return response()->json(['message' => 'Callback rejected: unable to verify transaction with Midtrans'], 400);
        }

        // Status bisa berupa object tunggal atau array (multi payment)
        $statusList = is_array($status) ? $status : [$status];
        $isSettled = false;
        foreach ($statusList as $s) {
            $txn = is_object($s) ? ($s->transaction_status ?? null) : ($s['transaction_status'] ?? null);
            $fraud = is_object($s) ? ($s->fraud_status ?? null) : ($s['fraud_status'] ?? null);

            if ($txn === 'settlement') {
                $isSettled = true;
            } elseif ($txn === 'capture' && in_array($fraud, ['accept', null], true)) {
                $isSettled = true;
            }
            if ($isSettled) break;
        }

        if (!$isSettled) {
            Log::warning('Midtrans callback: transaksi belum settled menurut Midtrans API.', [
                'order_id' => $topup->order_id,
            ]);
            return response()->json(['message' => 'Callback received']); // bukan error, hanya belum dibayar
        }

        // SEC (CRITICAL-2): kredit saldo idempotent & atomic — lockForUpdate,
        // cek ulang status pending di dalam transaction (anti double-credit).
        DB::transaction(function () use ($topup) {
            $topup = Topup::where('order_id', $topup->order_id)->lockForUpdate()->first();

            if (!$topup || $topup->status !== 'pending') {
                return; // sudah diproses → skip (idempotent)
            }

            $student = Student::where('id', $topup->student_id)->lockForUpdate()->first();

            $topup->update(['status' => 'success']);

            $oldBalance = (float) $student->wallet_balance;
            $student->wallet_balance = $oldBalance + (float) $topup->amount;
            $student->save();

            \App\Models\WalletLog::create([
                'student_id' => $student->id,
                'type' => 'topup',
                'amount' => $topup->amount,
                'last_balance' => $oldBalance,
                'new_balance' => $student->wallet_balance,
                'description' => 'Top-Up Online (Midtrans: ' . $topup->order_id . ')'
            ]);

            Log::info('Topup Sukses & Saldo Masuk: ' . $topup->order_id . ' untuk Siswa ID: ' . $student->id);
        });

        return response()->json(['message' => 'Callback received']);
    }

    // 3. FUNGSI CEK STATUS (Dipanggil Aplikasi Android untuk verifikasi akhir setelah bayar)
    // SEC (Tio, 2026-10-17 / MEDIUM-6 audit lama): OWNERSHIP WAJIB — token Sanctum
    // hanya boleh melihat status topup milik dirinya (parent_id) atau anaknya
    // (siswa yang tertaut ke akun ortu ini). Sebelumnya order_id bisa ditebak
    // (TOPUP-{student_id}-{timestamp}) dan nominal/status terbaca orang lain.
    public function checkStatus(Request $request, $order_id)
    {
        $topup = Topup::where('order_id', $order_id)->first();

        if (!$topup) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data transaksi tidak ditemukan.'
            ], 404);
        }

        $user = $request->user();
        $isOwner = (int) $topup->parent_id === (int) $user->id;
        $isOwnChild = $topup->student
            && (int) optional($topup->student)->user_id === (int) $user->id;

        if (! $isOwner && ! $isOwnChild) {
            // Respons sama dengan 404 di atas (anti enumerasi order_id).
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
