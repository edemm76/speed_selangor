<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pematuhan Tempoh (client feedback, for ISO): one row per file with the working days
 * taken against the Speed Selangor target, and whether the target was met.
 * Filters: zone, year/month received, result. Can be downloaded as CSV (Excel).
 */
class ComplianceController extends Controller
{
    /** Result filter values => labels */
    public const RESULTS = [
        'met' => 'Mematuhi',
        'not_met' => 'Tidak Mematuhi',
        'in_progress' => 'Dalam Proses (dalam tempoh)',
        'near' => 'Hampir Tarikh Akhir',
        'overdue' => 'Melebihi (belum selesai)',
    ];

    public function index(Request $request): View|StreamedResponse
    {
        $filters = $request->validate([
            'zone' => ['nullable', Rule::in(config('speed.zones'))],
            'year' => ['nullable', 'integer', 'between:2020,2100'],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'result' => ['nullable', Rule::in(array_keys(self::RESULTS))],
        ]);

        $all = Application::submitted()
            ->with(['vendor', 'statusHistories', 'meeting'])
            ->when($filters['zone'] ?? null, fn ($q, $zone) => $q->where('zone', $zone))
            ->orderBy('submitted_at')
            ->get()
            ->filter(fn ($a) => (! ($filters['year'] ?? null) || (int) $a->submitted_at->year === (int) $filters['year'])
                && (! ($filters['month'] ?? null) || (int) $a->submitted_at->month === (int) $filters['month']))
            ->map(fn (Application $a) => $this->row($a))
            ->values();

        $rows = ($filters['result'] ?? null) ? $all->where('result', $filters['result'])->values() : $all;

        if ($request->query('export') === 'csv') {
            return $this->csv($rows);
        }

        $decided = $all->whereIn('result', ['met', 'not_met']);
        $summary = [
            'total' => $all->count(),
            'decided' => $decided->count(),
            'met' => $all->where('result', 'met')->count(),
            'not_met' => $all->where('result', 'not_met')->count(),
            'rate' => $decided->count() ? round($all->where('result', 'met')->count() / $decided->count() * 100, 1) : null,
            'in_progress' => $all->whereIn('result', ['in_progress', 'near', 'overdue'])->count(),
            'near' => $all->where('result', 'near')->count(),
            'overdue' => $all->where('result', 'overdue')->count(),
        ];

        $years = Application::submitted()->get(['submitted_at'])->map(fn ($a) => $a->submitted_at->year)->unique()->sortDesc()->values();

        return view('admin.compliance.index', compact('rows', 'summary', 'filters', 'years'));
    }

    /** One table row: dates, working days and the compliance result */
    private function row(Application $a): array
    {
        $final = $a->current_status->isFinal();
        $days = $a->daysElapsed();
        $target = config('speed.target_days');

        $result = match (true) {
            $final => $days <= $target ? 'met' : 'not_met',
            $a->isOverdue() => 'overdue',
            $a->isNearDeadline() => 'near',
            default => 'in_progress',
        };

        return [
            'app' => $a,
            'reference_no' => $a->reference_no,
            'title' => $a->project_title,
            'applicant' => $a->vendor->displayName(),
            'lot' => $a->lotLine(),
            'zone' => $a->zone ?: '-',
            'received' => $a->submitted_at,
            'target_date' => $a->targetDate(),
            'decided' => $final ? $a->decidedAt() : null,
            'decision' => $final ? ($a->meeting?->result?->label() ?? $a->current_status->label()) : $a->current_status->label(),
            'days' => $days,
            'target' => $target,
            'result' => $result,
        ];
    }

    /** CSV for Excel (UTF-8 with BOM so Malay text shows correctly) */
    private function csv(Collection $rows): StreamedResponse
    {
        $name = 'Pematuhan-Tempoh-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Bil.', 'No. Fail', 'Tajuk Projek', 'Pemohon', 'No. Lot / Mukim', 'Zon', 'Tarikh Terima',
                'Tarikh Akhir Sasaran', 'Tarikh Keputusan', 'Keputusan / Status', 'Hari Bekerja', 'Sasaran (Hari Bekerja)', 'Pematuhan']);
            foreach ($rows as $i => $r) {
                fputcsv($out, [$i + 1, $r['reference_no'], $r['title'], $r['applicant'], $r['lot'], $r['zone'],
                    $r['received']->format('d/m/Y'), $r['target_date']?->format('d/m/Y'), $r['decided']?->format('d/m/Y') ?? '-',
                    $r['decision'], $r['days'], $r['target'], self::RESULTS[$r['result']]]);
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
