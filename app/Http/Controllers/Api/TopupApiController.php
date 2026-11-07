<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\Topup;
use App\Services\FlipTopupService;
use App\Services\DokuTopupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * API Topup Online — Flip for Business (Accept Payment Redirection v3).
 *
 * Menggantikan Espay & iPaymu secara permanen (2026-10-26). Endpoint gateway
 * lama (espay/inquiry, espay/notification, ipaymu/notification) sudah dicabut:
 * membiarkannya hidup berarti menyimpan jalur kredit saldo yang tidak lagi
 * dipakai dan tidak lagi diuji.
 *
 * SEC notes dipertahankan dari audit Tio 2026-10-17:
 *  - HIGH-1: requestTopup wajib auth:sanctum + throttle (routes/api.php).
 *  - Ownership wajib: token hanya boleh topup anak sendiri / dirinya.
 *  - order_id acak (anti enumerasi), bukan timestamp.
 *  - Webhook TANPA auth (dipanggil server Flip), validasi ketat fail-closed.
 *  - MEDIUM-2: checkStatus dilindungi Sanctum + ownership check.
 */
class TopupApiController extends Controller
{
    public function __construct(
        private FlipTopupService $flip,
        private DokuTopupService $doku
    ) {
    }

    // 1. Generate pembayaran (dipanggil aplikasi Android saat ortu klik Top Up).
    //    Return order_id + URL checkout Flip.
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

        // FAIL-CLOSED: payment gateway belum dikonfigurasi → jangan buat trx.
        if (! $this->flip->available()) {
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
        $topup->payment_method = FlipTopupService::METHOD;
        $topup->status = Topup::STATUS_PENDING;
        $topup->save();

        $payment = $this->flip->createPayment($topup);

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

        Log::info('Flip topup dibuat.', ['order_id' => $orderId, 'student_id' => $student->id]);

        return response()->json([
            'status' => 'success',
            'data' => [
                'order_id' => $orderId,
                'amount' => (float) $topup->amount,
                'payment_url' => $payment['url'],
            ],
        ]);
    }

    // 2. CALLBACK Flip — ditembak server Flip setelah pelanggan membayar.
    //    TANPA auth. Body form-urlencoded berisi `data` (JSON string) + `token`.
    //    Seluruh validasi (token, reference_id, bill_link_id, nominal,
    //    re-verifikasi ke API Flip, idempotent) ada di FlipTopupService.
    public function flipNotification(Request $request)
    {
        $payload = $this->flipPayload($request);

        [$httpStatus, $body] = $this->flip->handleNotification(
            $payload,
            $request->headers->all(),
            (string) $request->getContent()
        );

        return response()->json($body, $httpStatus);
    }

    // 2b. CALLBACK Doku — ditembak server Doku setelah pelanggan membayar.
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

        [$httpStatus, $body] = $this->doku->handleNotification(
            $payload,
            $request->headers->all(),
            (string) $request->getContent()
        );

        return response()->json($body, $httpStatus);
    }

    /**
     * Normalisasi body callback Flip menjadi array datar.
     *
     * Flip mengirim `application/x-www-form-urlencoded` dengan dua field:
     *   data  = JSON string berisi detail transaksi
     *   token = validation token
     * Sebagian setup mengirim JSON langsung. Keduanya diterima.
     *
     * @return array<string,mixed>
     */
    private function flipPayload(Request $request): array
    {
        $raw = $request->input('data');

        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $payload = $decoded;
                // Token bisa ada di body (di luar `data`) — sertakan.
                if ($request->filled('token')) {
                    $payload['token'] = (string) $request->input('token');
                }
                return $payload;
            }
        }

        if (is_array($raw)) {
            return $raw;
        }

        if ($request->isJson()) {
            return (array) $request->json()->all();
        }

        return (array) $request->post();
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
