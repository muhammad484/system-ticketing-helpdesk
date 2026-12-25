<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportFilterRequest;
use App\Models\Ticket;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(ReportFilterRequest $request): View
    {
        [$start, $end] = $request->period();

        $rows = $this->completedTickets($start, $end);
        $average = $rows === [] ? 0 : intdiv(array_sum(array_column($rows, 'seconds')), count($rows));

        return view('reports.index', [
            'completedTickets' => $rows,
            'periodLabel' => $this->periodLabel($start, $end),
            'summary' => [
                'total_finished' => count($rows),
                'avg_resolution' => $rows === [] ? '-' : $this->formatDuration($average),
            ],
        ]);
    }

    public function exportPdf(ReportFilterRequest $request): Response
    {
        [$start, $end] = $request->period();

        $pdf = Pdf::loadView('reports.pdf', [
            'completedTickets' => $this->completedTickets($start, $end),
            'periodLabel' => $this->periodLabel($start, $end),
        ])->setPaper('a4', 'landscape');

        // download=1 mengunduh langsung; selain itu tampil di browser/iframe.
        return $request->boolean('download')
            ? $pdf->download('laporan-rekap-tiket.pdf')
            : $pdf->stream('laporan-rekap-tiket.pdf');
    }

    /**
     * Tiket yang selesai (resolved_at) pada periode, dalam bentuk array yang dipakai view laporan dan PDF.
     *
     * @return array<int, array<string, string|int>>
     */
    private function completedTickets(Carbon $start, Carbon $end): array
    {
        return Ticket::query()
            ->with(['category', 'priority', 'assignee'])
            ->whereNotNull('resolved_at')
            ->whereBetween('resolved_at', [$start, $end])
            ->orderBy('resolved_at')
            ->get()
            ->map(fn (Ticket $t) => [
                'code' => $t->ticket_code,
                'title' => $t->subject,
                'category' => $t->category->categories,
                'priority' => $t->priority->priority,
                'technician' => $t->assignee?->name ?? '-',
                'finished_at' => $t->resolved_at->format('Y-m-d H:i'),
                'duration' => $this->formatDuration($t->durationInSeconds()),
                'seconds' => $t->durationInSeconds(),
            ])
            ->all();
    }

    private function formatDuration(int $seconds): string
    {
        $minutes = intdiv($seconds, 60);

        return intdiv($minutes, 60).'j '.($minutes % 60).'m';
    }

    private function periodLabel(Carbon $start, Carbon $end): string
    {
        return $start->translatedFormat('d F Y').' - '.$end->translatedFormat('d F Y');
    }
}
