<?php

namespace App\Http\Controllers;

use App\Models\Priority;
use App\Models\Status;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        // Jumlah tiket per status, dibatasi sesuai role (FR-08).
        $perStatus = Ticket::query()->visibleTo($user)
            ->join('status', 'status.id_status', '=', 'tickets.status_id')
            ->selectRaw('status.status as name, count(*) as total')
            ->groupBy('status.status')
            ->pluck('total', 'name');

        $stats = [
            'total' => (int) $perStatus->sum(),
            'needs_attention' => (int) $perStatus->get(Status::OPEN, 0),
            'in_progress' => (int) $perStatus->get(Status::IN_PROGRESS, 0),
            'done' => (int) ($perStatus->get(Status::RESOLVED, 0) + $perStatus->get(Status::CLOSED, 0)),
        ];

        // Grafik hanya untuk Admin/IT Support (FR-09).
        $showCharts = $user->isStaff();

        return view('dashboard', [
            'role' => $user->roleKey(),
            'stats' => $stats,
            'showCharts' => $showCharts,
            'categoryChart' => $showCharts ? $this->categoryDistribution($request) : null,
            'trendChart' => $showCharts ? $this->dailyTrend($request) : null,
            'attentionTickets' => $this->attentionTickets($request),
        ]);
    }

    /** @return array{labels: array<int, string>, data: array<int, int>} */
    private function categoryDistribution(Request $request): array
    {
        $rows = Ticket::query()->visibleTo($request->user())
            ->join('categories', 'categories.id_categories', '=', 'tickets.category_id')
            ->selectRaw('categories.categories as name, count(*) as total')
            ->groupBy('categories.categories')
            ->orderBy('categories.categories')
            ->pluck('total', 'name');

        return ['labels' => $rows->keys()->all(), 'data' => $rows->values()->map(fn ($n) => (int) $n)->all()];
    }

    /** Jumlah laporan masuk per hari selama 30 hari terakhir; hari kosong diisi 0. */
    private function dailyTrend(Request $request): array
    {
        $from = now()->subDays(29)->startOfDay();

        $perDay = Ticket::query()->visibleTo($request->user())
            ->where('tickets.created_at', '>=', $from)
            ->selectRaw('DATE(tickets.created_at) as day, count(*) as total')
            ->groupBy(DB::raw('DATE(tickets.created_at)'))
            ->pluck('total', 'day');

        $labels = [];
        $data = [];

        for ($i = 0; $i < 30; $i++) {
            $day = $from->copy()->addDays($i);
            $labels[] = $day->format('d/m');
            $data[] = (int) $perDay->get($day->toDateString(), 0);
        }

        return ['labels' => $labels, 'data' => $data];
    }

    /** 5 tiket aktif yang paling butuh perhatian: prioritas tertinggi dulu, lalu yang paling lama. */
    private function attentionTickets(Request $request)
    {
        // Urutan prioritas diturunkan dari target SLA (makin kecil makin mendesak).
        $rank = collect(Priority::SLA_HOURS)->sort()->keys()
            ->map(fn (string $name, int $i) => "WHEN '{$name}' THEN {$i}")
            ->implode(' ');

        return Ticket::query()->visibleTo($request->user())
            ->select('tickets.*')
            ->join('priority', 'priority.id_priority', '=', 'tickets.priority_id')
            ->whereHas('status', fn ($s) => $s->whereIn('status', [Status::OPEN, Status::IN_PROGRESS, Status::PENDING]))
            ->with(['user', 'assignee', 'category', 'priority', 'status'])
            ->orderByRaw("CASE priority.priority {$rank} ELSE 99 END")
            ->orderBy('tickets.created_at')
            ->limit(5)
            ->get();
    }
}
