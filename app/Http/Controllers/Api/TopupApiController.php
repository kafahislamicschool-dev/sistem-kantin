<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\Topup;
use App\Services\Gateways\TopupGatewayManager;
use App\Support\PaymentMethod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * API Topup Online — DOKU Checkout (non-SNAP).
 *
 * Flip for Business DIHAPUS PERMANEN 2026-11-08 (status akun tidak jelas,
 * nol transaksi tercatat). Espay & iPaymu sudah dicabut 2026-10-26. Endpoint gateway
 * lama (espay/inquiry, espay/notification, ipaymu/notification) sudah dicabut:
 * membiarkannya hidup berarti menyimpan jalur kredit saldo yang tidak lagi
 * dipakai dan tidak lagi diuji.
 *
 * SEC notes dipertahankan dari audit Tio 2026-10-17:
 *  - HIGH-1: requestTopup wajib auth:sanctum + throttle (routes/api.php).
 *  - Ownership wajib: token hanya boleh topup anak sendiri / dirinya.
 *  - order_id acak (anti enumerasi), bukan timestamp.
 *  - Webhook TANPA auth (dipanggil server DOKU), validasi ketat fail-closed.
 *  - MEDIUM-2: checkStatus dilindungi Sanctum + ownership check.
 */
class TopupApiController extends Controller
{
    public function __construct(
        private TopupGatewayManager $gateways
    ) {
    }

    // 1. Generate pembayaran (dipanggil aplikasi Android saat ortu klik Top Up).
    //    Return order_id + URL checkout DOKU.
    public function requestTopup(Request $request)
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'amount' => 'required|numeric|min:10000|max:10000000', // SEC (Tio): batas atas anti overflow
        ]);

        $student = Student::find($request->student_id);

        // SEC (Tio, 2026-10-17): OWNERSHIP WAJIB — token Sanctum hanya boleh
        // membuat topup untuk anaknya sendiri (students.user_id) atau dirinya
        // (parent_id). Tanpa ini, token ortu A dapat men-topup saldo siswa B.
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

        // GERBANG TOGGLE ADMIN: metode yang dinonaktifkan di menu Setting harus
        // ditolak juga di API. Aplikasi Android bisa memanggil endpoint ini
        // langsung, jadi menyembunyikan radio di portal web saja tidak cukup.
        if (! PaymentMethod::isEnabled($gateway::method())) {
            return response()->json([
                'status' => 'error',
                'message' => 'Pembayaran online sedang dinonaktifkan admin. Silakan gunakan topup manual.',
            ], 503);
        }

        // FAIL-CLOSED: gateway belum dikonfigurasi / mode tidak bisa
        // diselesaikan → jangan buat trx (tryResolve: mode salah cukup tidak
        // ditawarkan, bukan 500).
        $gateway = $this->gateways->tryResolve();

        if ($gateway === null || ! $gateway->available()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Pembayaran online belum tersedia. Silakan gunakan topup manual.'
            ], 503);
        }

        // SEC (Tio): order_id memakai random token, bukan timestamp yang bisa
        // ditebak (order enumeration).
        $orderId = Topup::generateOrderId($student->id);

        $topup = new Topup();
        $topup->order_id = $orderId;
        $topup->student_id = $student->id;
        $topup->parent_id = $user->id;
        $topup->amount = (float) $request->amount;
        $topup->payment_method = $gateway::method();
        $topup->status = Topup::STATUS_PENDING;
        $topup->save();

        $payment = $gateway->createPayment($topup);

        if ($payment === null) {
            // Jangan tinggalkan baris pending tanpa tautan bayar.
            $topup->delete();

            return response()->json([
                'status' => 'error',
                'message' => 'Gagal membuat pembayaran. Silakan coba lagi atau gunakan topup manual.'
            ], 502);
        }

        $topup->payment_url = $payment['url'];
        $topup->gateway_session_id = $payment['session_id'] ?? null;
        $topup->save();

        Log::info('DOKU topup dibuat.', ['order_id' => $orderId, 'student_id' => $student->id]);

        return response()->json([
            'status' => 'success',
            'data' => [
                'order_id' => $orderId,
                'amount' => (float) $topup->amount,
                'payment_url' => $payment['url'],
            ],
        ]);
    }

    // 2. CALLBACK Doku — ditembak server Doku setelah pelanggan membayar.
    //     TANPA auth. Body JSON Notification (order.invoice_number,
    //     transaction.status, dst) + header Client-Id/Request-Id/
    //     Request-Timestamp/Signature. Seluruh validasi ada di
    //     DokuTopupService: signature, invoice dikenal, lalu RE-VERIFIKASI ke
    //     Check Status API sebelum saldo dikredit.
    public function dokuNotification(Request $request)
    {
        $payload = $request->isJson()
            ? (array) $request->json()->all()
            : (array) $request->post();

        $gateway = $this->gateways->tryResolve();

        if ($gateway === null) {
            return response()->json(['status' => 'error', 'message' => 'Gateway unavailable'], 503);
        }

        [$httpStatus, $body] = $gateway->handleNotification(
            $payload,
            $request->headers->all(),
            (string) $request->getContent()
        );

        return response()->json($body, $httpStatus);
    }

    // 3. CEK STATUS (dipanggil aplikasi Android untuk verifikasi akhir).
    //    SEC (Tio, 2026-10-17 / MEDIUM-6): OWNERSHIP WAJIB — token Sanctum
    //    hanya boleh melihat status topup milik dirinya / anaknya.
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
                'payment_status' => $topup->status, // pending, success, atau failed
                'created_at' => $topup->created_at->format('Y-m-d H:i:s')
            ]
        ]);
    }
}
