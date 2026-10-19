<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\Topup;
use App\Services\EspayTopupService;
use App\Services\IpaymuTopupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * API Topup Online — ESPAY Payment Gateway (migrasi dari Midtrans, 2026-10-19).
 *
 * SEC notes dipertahankan dari audit Tio 2026-10-17:
 *  - HIGH-1: requestTopup wajib auth:sanctum + throttle (routes/api.php).
 *  - Ownership wajib: token hanya boleh topup anak sendiri / dirinya.
 *  - order_id acak (anti enumerasi), bukan timestamp.
 *  - Webhook TANPA auth (dipanggil server ESPAY), validasi ketat fail-closed.
 *  - MEDIUM-2: checkStatus dilindungi Sanctum + ownership check.
 */
class TopupApiController extends Controller
{
    public function __construct(
        private EspayTopupService $espay,
        private IpaymuTopupService $ipaymu
    ) {
    }

    // 1. Generate pembayaran (dipanggil aplikasi Android saat ortu klik Top Up).
    //    Return paymentId + konfigurasi Embed Kit untuk halaman pembayaran.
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
        if (! $this->espay->available()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Pembayaran online belum tersedia. Silakan gunakan topup manual.'
            ], 503);
        }

        // SEC (Tio): order_id memakai random token, bukan timestamp yang bisa
        // ditebak (order enumeration).
        // order_id wajib <= 20 karakter (batas ESPAY paymentId/order_id).
        $orderId = Topup::generateOrderId($student->id);

        $topup = new Topup();
        $topup->order_id = $orderId;
        $topup->student_id = $student->id;
        $topup->parent_id = $user->id;
        $topup->amount = (float) $request->amount;
        $topup->payment_method = 'espay';
        $topup->status = Topup::STATUS_PENDING;
        $topup->save();

        Log::info('Espay topup dibuat.', ['order_id' => $orderId, 'student_id' => $student->id]);

        return response()->json([
            'status' => 'success',
            'data' => [
                'order_id' => $orderId,
                'amount' => (float) $topup->amount,
                'payment' => $this->espay->embedKitData($topup),
            ],
        ]);
    }

    // 2a. INQUIRY — ditembak server ESPAY saat pelanggan membuka halaman bayar.
    //     SEC (MEDIUM-1): TANPA auth (dipanggil server ESPAY), throttle 60x/menit,
    //     validasi signature ketat fail-closed di service.
    public function inquiry(Request $request)
    {
        $result = $this->espay->handleInquiry($request->post());

        // Docs ESPAY: sukses = error_code "0000". Terima juga "0" demi
        // kompatibilitas instalasi lama, tapi jangan pernah kirim yang lain.
        $success = in_array((string) ($result['error_code'] ?? '1'), ['0000', '0'], true);

        return response()->json($result, $success ? 200 : 400);
    }

    // 2b. PAYMENT REPORT / Payment Notification — ditembak server ESPAY setelah
    //     pelanggan membayar. TANPA auth; validasi signature+amount+idempotent
    //     di service (kredit saldo atomic & anti double-credit).
    public function notification(Request $request)
    {
        $result = $this->espay->handlePaymentNotification($request->post());

        $success = ($result['error_code'] ?? '0001') === '0000';

        return response()->json($result, $success ? 200 : 400);
    }

    // 2c. CALLBACK iPaymu — ditembak server iPaymu setelah pelanggan membayar.
    //     TANPA auth. Body bisa form-urlencoded atau JSON (tergantung setting
    //     dashboard iPaymu), jadi keduanya diambil. Seluruh validasi
    //     (signature, nominal, re-verify /transaction, idempotent) di service.
    public function ipaymuNotification(Request $request)
    {
        $payload = $request->isJson()
            ? (array) $request->json()->all()
            : (array) $request->post();

        // Raw body ikut dikirim: signature callback iPaymu bisa dihitung dari
        // string body apa adanya (form-urlencoded), bukan hanya dari array hasil
        // parse. Tanpa ini, verifikasi signature gagal untuk callback asli.
        [$httpStatus, $body] = $this->ipaymu->handleNotification(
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
