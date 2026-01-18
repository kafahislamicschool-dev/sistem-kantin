<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Student;
use App\Services\TransactionService;
use Illuminate\Http\Request;
use Exception;

class PosController extends Controller
{
    protected $transactionService;

    // Inject Service 'Otak' yang tadi kita buat
    public function __construct(TransactionService $transactionService)
    {
        $this->transactionService = $transactionService;
    }

    // 1. TAMPILKAN HALAMAN KASIR
    public function index()
    {
        // Kirim data produk ke view buat ditampilkan di list (sementara load semua)
        // Nanti bisa kita upgrade pake AJAX search biar ringan
        $products = Product::where('stock', '>', 0)->get();
        
        return view('pos.index', compact('products'));
    }

    // 2. PROSES PEMBAYARAN (DARI KLIK TOMBOL BAYAR)
    public function store(Request $request)
    {
        // Validasi input dari frontend
        $request->validate([
            'card_id' => 'required|string', // NFC Card ID atau NIS
            'cart' => 'required|array',     // List barang belanjaan
            'cart.*.id' => 'required|exists:products,id',
            'cart.*.qty' => 'required|integer|min:1',
        ]);

        try {
            // Cari Siswa berdasarkan Kartu NFC (Prioritas) atau NIS
            $student = Student::where('nfc_card_id', $request->card_id)
                        ->orWhere('nis', $request->card_id)
                        ->first();

            if (!$student) {
                return response()->json(['message' => 'Siswa tidak ditemukan / Kartu belum terdaftar!'], 404);
            }

            // Siapkan format cart sesuai request Service
            // Frontend kirim: { id: 1, qty: 2 }
            // Service butuh: { product_id: 1, qty: 2 }
            $items = array_map(function($item) {
                return ['product_id' => $item['id'], 'qty' => $item['qty']];
            }, $request->cart);

            // PANGGIL SERVICE SAKTI KITA! 🔥
            $transaction = $this->transactionService->processTransaction(
                $student, 
                $items, 
                $request->user()->id // ID User yang sedang login (Kasir)
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Transaksi Berhasil!',
                'invoice' => $transaction->invoice_code,
                'sisa_saldo' => $transaction->student->wallet_balance
            ]);

        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }
}