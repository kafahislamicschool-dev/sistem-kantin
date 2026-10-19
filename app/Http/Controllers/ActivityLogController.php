<?php

namespace App\Http\Controllers;

use App\Exports\ActivityLogExport;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * TRACKING LOG — admin only.
 *
 * Tujuan utama: bisa menjawab "siapa mengubah uang ini, kapan, berapa".
 * Karena itu filter utama bukan cuma tanggal, tapi juga jenis event uang
 * dan penanda "perlu ditinjau".
 */
class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->only(['from', 'to', 'event', 'actor', 'subject', 'q', 'flagged']);

        $query = ActivityLog::query()->latest('id');

        if (! empty($filters['from'])) {
            $query->where('created_at', '>=', $filters['from'] . ' 00:00:00');
        }

        if (! empty($filters['to'])) {
            $query->where('created_at', '<=', $filters['to'] . ' 23:59:59');
        }

        if (! empty($filters['event'])) {
            $query->where('event', $filters['event']);
        }

        if (! empty($filters['actor'])) {
            $query->where('actor_id', (int) $filters['actor']);
        }

        if (! empty($filters['subject'])) {
            $query->where('subject_type', $filters['subject']);
        }

        if (! empty($filters['flagged'])) {
            $query->where('flag_needs_review', true);
        }

        if (! empty($filters['q'])) {
            $term = '%' . str_replace(['%', '_'], ['\%', '\_'], $filters['q']) . '%';
            $query->where(function ($sub) use ($term) {
                $sub->where('description', 'like', $term)
                    ->orWhere('subject_label', 'like', $term)
                    ->orWhere('actor_name', 'like', $term)
                    ->orWhere('reference', 'like', $term);
            });
        }

        $logs = $query->paginate(50)->withQueryString();

        // Ringkasan cepat: berapa yang ditandai & total nominal uang tercatat.
        $summary = [
            'flagged' => ActivityLog::where('flag_needs_review', true)
                ->when(! empty($filters['from']), fn ($q) => $q->where('created_at', '>=', $filters['from'] . ' 00:00:00'))
                ->when(! empty($filters['to']), fn ($q) => $q->where('created_at', '<=', $filters['to'] . ' 23:59:59'))
                ->count(),
            'money_in' => (float) ActivityLog::whereIn('event', ['topup_manual', 'topup_approve', 'topup_gateway', 'wallet_adjust'])
                ->where('amount', '>', 0)
                ->when(! empty($filters['from']), fn ($q) => $q->where('created_at', '>=', $filters['from'] . ' 00:00:00'))
                ->when(! empty($filters['to']), fn ($q) => $q->where('created_at', '<=', $filters['to'] . ' 23:59:59'))
                ->sum('amount'),
            'money_out' => (float) ActivityLog::where('event', 'pos_pay')
                ->when(! empty($filters['from']), fn ($q) => $q->where('created_at', '>=', $filters['from'] . ' 00:00:00'))
                ->when(! empty($filters['to']), fn ($q) => $q->where('created_at', '<=', $filters['to'] . ' 23:59:59'))
                ->sum('amount'),
        ];

        $events = ActivityLog::query()->select('event')->distinct()->orderBy('event')->pluck('event');
        $subjects = ActivityLog::query()->select('subject_type')->whereNotNull('subject_type')->distinct()->orderBy('subject_type')->pluck('subject_type');
        $actors = \App\Models\User::query()->orderBy('name')->get(['id', 'name', 'role']);

        return view('activity-logs.index', compact('logs', 'filters', 'summary', 'events', 'subjects', 'actors'));
    }

    public function show(ActivityLog $activityLog)
    {
        return view('activity-logs.show', ['log' => $activityLog]);
    }

    /**
     * Export CSV (streamed).
     *
     * Dibatasi 92 hari per export agar tidak menarik ratusan ribu baris ke
     * memori; kalau admin butuh rentang lebih panjang, export bertahap.
     */
    public function export(Request $request)
    {
        $from = $request->input('from') ?: now()->subDays(30)->toDateString();
        $to = $request->input('to') ?: now()->toDateString();

        $start = \Carbon\Carbon::parse($from);
        $end = \Carbon\Carbon::parse($to);

        if ($start->diffInDays($end) > 92) {
            abort(422, 'Rentang export maksimal 92 hari. Silakan export bertahap.');
        }

        $query = ActivityLog::query()
            ->whereBetween('created_at', [$start->copy()->startOfDay(), $end->copy()->endOfDay()])
            ->orderBy('id');

        if ($request->filled('event')) {
            $query->where('event', $request->input('event'));
        }

        if ($request->filled('flagged')) {
            $query->where('flag_needs_review', true);
        }

        $base = 'tracking-log-' . $start->format('Ymd') . '-' . $end->format('Ymd');

        // XLSX: satu klik langsung rapi di Excel (kolom auto-width, teks aman).
        if ($request->input('format') === 'xlsx') {
            return Excel::download(new ActivityLogExport($query), $base . '.xlsx');
        }

        $filename = $base . '.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8

            fputcsv($out, [
                'Waktu', 'Pelaku', 'Role', 'Event', 'Objek', 'Label',
                'Nominal', 'Saldo Sebelum', 'Saldo Sesudah', 'Metode', 'Referensi',
                'Perlu Ditinjau', 'Keterangan', 'IP',
            ]);

            $query->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $log) {
                    fputcsv($out, [
                        $log->created_at?->format('Y-m-d H:i:s'),
                        $log->actor_name ?? '-',
                        $log->actor_role ?? '-',
                        $log->eventLabel(),
                        $log->subject_type ?? '-',
                        $log->subject_label ?? '-',
                        $log->amount !== null ? number_format((float) $log->amount, 2, '.', '') : '',
                        $log->balance_before !== null ? number_format((float) $log->balance_before, 2, '.', '') : '',
                        $log->balance_after !== null ? number_format((float) $log->balance_after, 2, '.', '') : '',
                        $log->payment_method ?? '-',
                        $log->reference ?? '-',
                        $log->flag_needs_review ? 'YA' : 'tidak',
                        $log->description ?? '',
                        $log->ip_address ?? '-',
                    ]);
                }
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
