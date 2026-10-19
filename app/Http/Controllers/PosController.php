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
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Carbon\Carbon; // 🔥 Wajib ada buat ngecek tanggal hari ini

class PosController extends Controller
{
    /**
     * SEC (Tahap 1, 2026-10-19): batas percobaan per KARTU per menit.
     *
     * `nfc_card_id` hanya 4 digit (10.000 kombinasi). Tanpa batas per kartu,
     * satu kasir bisa menebak kartu siswa lain terus-menerus dan memotong
     * saldo mereka. Throttle per-IP (30/menit) di routes/web.php TIDAK cukup
     * karena satu mesin kasir bisa dipakai bergantian / banyak request dalam
     * menit yang sama masih bisa menebak puluhan kartu.
     */
    public const MAX_ATTEMPTS_PER_CARD = 10;

    public function index()
    {
        $products = Product::where('stock', '>', 0)->get();
        return view('pos.index', compact('products'));
    }

    public function store(Request $request)
    {
        // 1. VALIDASI INPUT
        $validator = Validator::make($request->all(), [
            // SEC (Tahap 1): dibatasi ketat — kartu kantin hanya 4 digit.
            // max:32 mencegah payload raksasa dipakai untuk fingerprint
            // limiter / query pencarian.
            'nfc_card_id'  => 'required|string|max:32',
            'cart'         => 'required|array',
            'total_amount' => 'required|numeric|min:1'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validasi Gagal: ' . $validator->errors()->first()
            ], 422);
        }

        // Validasi item cart: qty & id wajib valid (harga dari klien DIABAIKAN)
        $validator->after(function ($v) use ($request) {
            foreach ((array) $request->cart as $i => $item) {
                if (!isset($item['id']) || !is_numeric($item['id'])) {
                    $v->errors()->add("cart.$i.id", 'Produk tidak valid!');
                }
                if (!isset($item['qty']) || !is_numeric($item['qty']) || (int) $item['qty'] < 1) {
                    $v->errors()->add("cart.$i.qty", 'Qty tidak valid!');
                }
            }
        });
        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validasi Gagal: ' . $validator->errors()->first()
            ], 422);
        }

        // SEC (CRITICAL-1): total_amount dari klien TIDAK dipercaya.
        // Nilai klien hanya disimpan untuk deteksi & pencatatan mismatch di log;
        // semua perhitungan uang memakai total hasil hitung ulang server.
        $clientAmount = (float) preg_replace('/[^0-9]/', '', $request->total_amount);

        // Normalisasi cart (id & qty bersih) sebelum dipakai di mana pun
        $cart = collect($request->cart)
            ->map(fn ($item) => ['id' => (int) $item['id'], 'qty' => (int) $item['qty']])
            ->values()->all();

        // 2. CEK DATA SISWA BERDASARKAN KARTU (Sambil narik data Kelasnya)
        //
        // SEC (Tahap 1): rate limiter per kartu DINAIKKAN SEBELUM lookup,
        // supaya percobaan kartu yang TIDAK dikenal (404) tetap ikut dihitung
        // — kalau dihitung hanya saat sukses, brute-force 4 digit justru lolos
        // (semua tebakan salah = tidak pernah kena limit).
        $cardKey = 'pos-card:' . Str::lower(trim((string) $request->nfc_card_id));

        if (RateLimiter::tooManyAttempts($cardKey, self::MAX_ATTEMPTS_PER_CARD)) {
            $retryAfter = RateLimiter::availableIn($cardKey);

            Log::warning('POS: rate limit per kartu terlampaui', [
                'card'       => Str::mask(Str::lower(trim((string) $request->nfc_card_id)), '*', 0, -2),
                'cashier_id' => $request->user()?->id,
                'ip'         => $request->ip(),
                'retry_after'=> $retryAfter,
            ]);

            return response()->json([
                'status'  => 'error',
                'message' => 'Terlalu banyak percobaan kartu ini. Coba lagi dalam ' . $retryAfter . ' detik.',
            ], 429)->header('Retry-After', (string) $retryAfter);
        }

        RateLimiter::hit($cardKey, 60);

        $student = Student::with('schoolClass')->where('nfc_card_id', $request->nfc_card_id)->first();
        if (!$student) {
            return response()->json(['status' => 'error', 'message' => 'Kartu Tidak Dikenal!'], 404);
        }

        // 3. CEK KECUKUPAN SALDO DOMPET
        // SEC (CRITICAL-1): pre-check memakai perkiraan total hasil hitung server
        // (price_sell × qty) — bukan total dari klien. Final check tetap dilakukan
        // ulang di dalam DB transaction dengan row lock (pola TransactionService).
        $payAmount = 0.0;
        foreach ($cart as $item) {
            $product = Product::find($item['id']);
            if (!$product) {
                return response()->json(['status' => 'error', 'message' => 'Produk tidak valid!'], 404);
            }
            $payAmount += $product->price_sell * $item['qty'];
        }
        $payAmount = round($payAmount, 2);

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

        // 5. CEK KETERSEDIAAN STOK (anti barang gaib; total final dihitung ulang di dalam transaction)
        foreach ($cart as $item) {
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

        // Catat percobaan manipulasi total oleh klien (audit trail, tanpa merusak flow)
        if ($clientAmount !== $payAmount) {
            Log::warning('POS total mismatch: klien kirim ' . $clientAmount . ', server hitung ' . $payAmount, [
                'student_id' => $student->id,
                'cashier_id' => Auth::id(),
            ]);
        }

        // 6. EKSEKUSI TRANSAKSI KASIR (DB TRANSACTION)
        try {
            $transaction = DB::transaction(function () use ($cart, $student, $payAmount) {

                // Hitung ulang total dengan row lock (pola TransactionService):
                // pastikan harga & stok diambil dari DB terkunci, total server yang dipakai.
                $serverTotal = 0;
                $cartItems = [];
                foreach ($cart as $item) {
                    $product = Product::lockForUpdate()->find($item['id']);
                    if (!$product) {
                        throw new \Exception('Produk tidak valid!');
                    }
                    if ($product->stock < $item['qty']) {
                        throw new \Exception('Stok "' . $product->name . '" tidak cukup! Sisa: ' . $product->stock);
                    }
                    $serverTotal += $product->price_sell * $item['qty'];
                    $cartItems[] = ['product' => $product, 'qty' => $item['qty']];
                }
                $serverTotal = round($serverTotal, 2);

                // Kunci saldo siswa biar gak bisa di-charge dobel bersamaan
                $student = Student::lockForUpdate()->find($student->id);

                // A. Simpan Header Transaksi (total dari SERVER, bukan klien)
                $newTransaction = Transaction::create([
                    'invoice_code' => 'INV-' . time() . rand(100, 999),
                    'student_id'   => $student->id,
                    'cashier_id'   => Auth::id(),
                    'total_amount' => $serverTotal,
                    'status'       => 'success',
                ]);

                // B. Potong Saldo Siswa
                $oldBalance = (float) $student->wallet_balance;
                if ($oldBalance < $serverTotal) {
                    throw new \Exception("Saldo tidak cukup! Saldo: $oldBalance, Tagihan: $serverTotal");
                }
                $student->wallet_balance = $oldBalance - $serverTotal;
                $student->save();

                // C. Catat Log (Audit Trail)
                WalletLog::create([
                    'student_id'   => $student->id,
                    'type'         => 'debit',
                    'amount'       => $serverTotal,
                    'last_balance' => $oldBalance,
                    'new_balance'  => $student->wallet_balance,
                    'description'  => 'Jajan di Kantin (Ref: ' . $newTransaction->invoice_code . ')'
                ]);

                // TRACKING LOG: pembayaran POS (uang keluar dari dompet siswa).
                \App\Services\ActivityLogger::recordMoney(
                    'pos_pay',
                    $student,
                    -1 * $serverTotal,
                    $oldBalance,
                    (float) $student->wallet_balance,
                    [
                        'description' => 'Pembayaran POS ' . $newTransaction->invoice_code,
                        'payment_method' => 'pos',
                        'reference' => $newTransaction->invoice_code,
                    ]
                );

                // D. Simpan Detail Barang, Modal, & Potong Stok (harga dari SERVER).
            // Sumber kebenaran = angka PER UNIT (harga jual & modal per barang);
            // `subtotal` hanya cache turunan qty x harga jual per unit.
            foreach ($cartItems as $data) {
                $product = $data['product'];
                $qty = $data['qty'];

                TransactionItem::create([
                    'transaction_id'         => $newTransaction->id,
                    'product_id'             => $product->id,
                    'qty'                    => $qty,
                    'price_at_transaction'   => $product->price_sell,
                    'capital_at_transaction' => $product->price_capital,
                    'subtotal'               => $qty * $product->price_sell,
                ]);

                $product->decrement('stock', $qty);
            }

                 return $newTransaction;
            });

            // 7. RESPONSE SUKSES (saldo segar dibaca ulang dari DB)
            $freshBalance = $student->fresh()->wallet_balance;
            return response()->json([
                'status' => 'success',
                'message' => 'Transaksi Berhasil!',
                'transaction_id' => $transaction->id,
                'sisa_saldo' => $freshBalance,
            ], 200);

        } catch (\Exception $e) {
            // SEC (HIGH-2): pesan exception mentah tidak dikirim ke klien
            Log::error('POS transaksi gagal: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Transaksi gagal diproses. Silakan coba lagi.'
            ], 500);
        }
    }

    public function printReceipt(Transaction $transaction)
    {
        $transaction->load(['items.product', 'student']);
        return view('pos.receipt', compact('transaction'));
    }
}