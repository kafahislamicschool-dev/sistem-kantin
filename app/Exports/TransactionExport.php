<?php

namespace App\Exports;

use App\Models\Transaction;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

/**
 * RINCIAN PEMBELIAN SISWA (EXPORT XLSX).
 *
 * Satu sheet, satu baris per NOTA — persis laporan di layar. Yang diambil
 * adalah UANG KOTOR: kolom `Subtotal Pembelian` = total_amount nota itu,
 * lalu di baris paling bawah dijumlahkan jadi TOTAL PEMASUKAN KOTOR.
 *
 * Sengaja TIDAK memecah per barang, karena pertanyaan yang dijawab laporan
 * ini adalah "nota apa saja dan berapa uang yang masuk", bukan analisis HPP.
 * Analisis modal/laba/setoran supplier sudah punya halaman sendiri
 * (Laporan Laba Rugi), jadi di sini tidak diduplikasi.
 *
 * Template: judul, periode, waktu cetak, header berwarna, garis tabel,
 * kolom rupiah diformat angka, total di bawah, dan baris header dibekukan.
 */
class TransactionExport extends DefaultValueBinder implements
    FromArray,
    ShouldAutoSize,
    WithColumnFormatting,
    WithCustomValueBinder,
    WithEvents,
    WithStrictNullComparison
{
    /** @var Collection<int, Transaction> */
    protected $transactions;

    protected string $periodLabel;

    /** CSV tidak boleh dapat format angka, kalau tidak nilainya jadi teks "25,000". */
    protected bool $forCsv;

    protected int $headingRow = 5;

    protected int $firstDataRow = 6;

    public function __construct(Collection $transactions, string $periodLabel, bool $forCsv = false)
    {
        $this->transactions = $transactions;
        $this->periodLabel = $periodLabel;
        $this->forCsv = $forCsv;
    }

    /**
     * Susunan baris: 4 baris judul, header, data, total.
     */
    public function array(): array
    {
        $rows = [];

        $rows[] = ['LAPORAN PEMBELIAN SISWA'];
        $rows[] = ['Kantin Kaffah Islamic School'];
        $rows[] = ['Periode: ' . $this->periodLabel];
        $rows[] = ['Dicetak: ' . now()->format('d-m-Y H:i') . ' WIB'];

        $rows[] = [
            'No',
            'Kode Invoice',
            'Waktu Transaksi',
            'Nama Siswa',
            'Kelas',
            'Kasir',
            'Subtotal Pembelian (Rp)',
        ];

        $total = 0.0;
        $no = 1;

        foreach ($this->transactions as $trx) {
            $subtotal = (float) $trx->total_amount;
            $total += $subtotal;

            $rows[] = [
                $no++,
                $trx->invoice_code,
                $trx->created_at ? $trx->created_at->format('d-m-Y H:i') : '-',
                $trx->student->name ?? '-',
                $trx->student->schoolClass->name ?? '-',
                $trx->cashier->name ?? '-',
                $subtotal,
            ];
        }

        // Baris total di paling bawah.
        $rows[] = [
            '',
            '',
            '',
            '',
            '',
            'TOTAL PEMASUKAN KOTOR',
            round($total, 2),
        ];

        return $rows;
    }

    public function columnFormats(): array
    {
        // CSV harus angka murni supaya bisa langsung di-SUM / pivot di Excel.
        if ($this->forCsv) {
            return [];
        }

        return [
            'G' => '#,##0',
        ];
    }

    /**
     * Kode invoice dan waktu dipaksa teks supaya Excel tidak mengubahnya
     * jadi angka/notasi ilmiah saat file dibuka.
     */
    public function bindValue(Cell $cell, $value)
    {
        if (is_string($value) && $value !== '') {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function registerEvents(): array
    {
        // CSV tidak punya konsep styling; lewati seluruh dekorasi.
        if ($this->forCsv) {
            return [];
        }

        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                $lastRow = $this->firstDataRow + $this->transactions->count() - 1;
                $totalRow = $lastRow + 1;
                $lastCol = 'G';

                // ---------- JUDUL ----------
                $sheet->mergeCells("A1:{$lastCol}1");
                $sheet->mergeCells("A2:{$lastCol}2");
                $sheet->mergeCells("A3:{$lastCol}3");
                $sheet->mergeCells("A4:{$lastCol}4");

                $sheet->getStyle('A1')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => '0F172A']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT],
                ]);

                $sheet->getStyle('A2')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '1A9BD5']],
                ]);

                $sheet->getStyle('A3:A4')->applyFromArray([
                    'font' => ['size' => 10, 'color' => ['rgb' => '475569']],
                ]);

                $sheet->getRowDimension(1)->setRowHeight(26);
                $sheet->getRowDimension(5)->setRowHeight(30);

                // ---------- HEADER TABEL ----------
                $headerRange = "A{$this->headingRow}:{$lastCol}{$this->headingRow}";

                $sheet->getStyle($headerRange)->applyFromArray([
                    'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => '1A9BD5'],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                        'wrapText' => true,
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => 'FFFFFF'],
                        ],
                    ],
                ]);

                // ---------- AREA DATA ----------
                if ($this->transactions->isNotEmpty()) {
                    $dataRange = "A{$this->firstDataRow}:{$lastCol}{$lastRow}";

                    $sheet->getStyle($dataRange)->applyFromArray([
                        'borders' => [
                            'allBorders' => [
                                'borderStyle' => Border::BORDER_THIN,
                                'color' => ['rgb' => 'E2E8F0'],
                            ],
                        ],
                        'font' => ['size' => 10, 'color' => ['rgb' => '1E293B']],
                        'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                    ]);

                    // Kolom angka & tanggal rata tengah, nominal rata kanan.
                    $sheet->getStyle("A{$this->firstDataRow}:A{$lastRow}")
                        ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("C{$this->firstDataRow}:C{$lastRow}")
                        ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("G{$this->firstDataRow}:G{$lastRow}")
                        ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                    // Belang-belang baris supaya mata mudah menyusuri data.
                    for ($r = $this->firstDataRow; $r <= $lastRow; $r++) {
                        if (($r - $this->firstDataRow) % 2 === 1) {
                            $sheet->getStyle("A{$r}:{$lastCol}{$r}")->applyFromArray([
                                'fill' => [
                                    'fillType' => Fill::FILL_SOLID,
                                    'startColor' => ['rgb' => 'F8FAFC'],
                                ],
                            ]);
                        }
                    }
                }

                // ---------- BARIS TOTAL ----------
                $sheet->getStyle("A{$totalRow}:{$lastCol}{$totalRow}")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '0F172A']],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'E0F2FE'],
                    ],
                    'borders' => [
                        'top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '1A9BD5']],
                        'bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'BAE6FD']],
                    ],
                ]);

                $sheet->getStyle("F{$totalRow}")
                    ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $sheet->getStyle("G{$totalRow}")
                    ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                $sheet->getRowDimension($totalRow)->setRowHeight(22);

                // ---------- TAMPILAN SHEET ----------
                $sheet->freezePane('A' . $this->firstDataRow);
                $sheet->setAutoFilter("A{$this->headingRow}:{$lastCol}{$this->headingRow}");
                $sheet->getSheetView()->setZoomScale(100);

                $sheet->getColumnDimension('A')->setWidth(6);
                $sheet->getColumnDimension('B')->setWidth(24);
                $sheet->getColumnDimension('C')->setWidth(19);
                $sheet->getColumnDimension('D')->setWidth(24);
                $sheet->getColumnDimension('E')->setWidth(14);
                $sheet->getColumnDimension('F')->setWidth(16);
                $sheet->getColumnDimension('G')->setWidth(24);

                $sheet->setTitle('Rincian Pembelian');
            },
        ];
    }
}
