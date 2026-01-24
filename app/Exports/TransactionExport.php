<?php

namespace App\Exports;

use App\Models\Transaction;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TransactionExport implements FromCollection, WithHeadings, WithMapping, WithStyles
{
    protected $startDate;
    protected $endDate;

    public function __construct($startDate, $endDate)
    {
        $this->startDate = $startDate;
        $this->endDate = $endDate;
    }

    // 1. AMBIL DATA SESUAI FILTER
    public function collection()
    {
        return Transaction::with(['student', 'cashier'])
            ->whereDate('created_at', '>=', $this->startDate)
            ->whereDate('created_at', '<=', $this->endDate)
            ->where('status', 'success')
            ->latest()
            ->get();
    }

    // 2. HEADER KOLOM EXCEL
    public function headings(): array
    {
        return [
            'Invoice Code',
            'Waktu Transaksi',
            'Nama Siswa',
            'Kelas',
            'Kasir Bertugas',
            'Total Belanja (Rp)',
        ];
    }

    // 3. MAPPING DATA (Isi Baris)
    public function map($transaction): array
    {
        return [
            $transaction->invoice_code,
            $transaction->created_at->format('d-m-Y H:i'),
            $transaction->student->name,
            $transaction->student->schoolClass->name ?? '-',
            $transaction->cashier->name,
            $transaction->total_amount, // Biarkan angka murni biar bisa di-sum di Excel
        ];
    }

    // 4. STYLING (Bikin Header Bold)
    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]], // Baris 1 Bold
        ];
    }
}