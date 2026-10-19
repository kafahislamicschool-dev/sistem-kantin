<?php

namespace App\Exports;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

/**
 * Export Tracking Log ke XLSX.
 *
 * Kenapa FromQuery + WithChunkReading: log bisa puluhan ribu baris. Query
 * builder + chunk 1000 membuat memori tetap datar, tidak peduli rentangnya.
 *
 * Kenapa WithCustomValueBinder: order_id seperti "PT261019122123-BUIJ6" dan
 * nomor kartu bisa "dibantu" Excel menjadi angka/notasi ilmiah. Semua string
 * dipaksa sebagai teks eksplisit supaya rekap tidak berubah saat dibuka.
 */
class ActivityLogExport extends DefaultValueBinder implements FromQuery, WithChunkReading, WithHeadings, WithMapping, ShouldAutoSize, WithCustomValueBinder
{
    public function __construct(private Builder $query)
    {
    }

    public function query(): Builder
    {
        return $this->query;
    }

    public function chunkSize(): int
    {
        return 1000;
    }

    public function headings(): array
    {
        return [
            'Waktu', 'Pelaku', 'Role', 'Event', 'Objek', 'Label',
            'Nominal', 'Saldo Sebelum', 'Saldo Sesudah', 'Metode', 'Referensi',
            'Perlu Ditinjau', 'Keterangan', 'IP',
        ];
    }

    /** @param  ActivityLog  $log */
    public function map($log): array
    {
        return [
            $log->created_at?->format('Y-m-d H:i:s'),
            $log->actor_name ?? '-',
            $log->actor_role ?? '-',
            $log->eventLabel(),
            $log->subject_type ?? '-',
            $log->subject_label ?? '-',
            $log->amount !== null ? (float) $log->amount : null,
            $log->balance_before !== null ? (float) $log->balance_before : null,
            $log->balance_after !== null ? (float) $log->balance_after : null,
            $log->payment_method ?? '-',
            $log->reference ?? '-',
            $log->flag_needs_review ? 'YA' : 'tidak',
            $log->description ?? '',
            $log->ip_address ?? '-',
        ];
    }

    /** Paksa teks untuk kolom yang rawan diubah Excel jadi angka. */
    public function bindValue(Cell $cell, $value)
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }
}
