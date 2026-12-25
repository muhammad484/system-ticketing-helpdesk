<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTicketRequest;
use App\Http\Requests\TicketFilterRequest;
use App\Models\Category;
use App\Models\Priority;
use App\Models\Role;
use App\Models\Status;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function index(TicketFilterRequest $request): View
    {
        $this->authorize('viewAny', Ticket::class);

        $filters = $request->validated();
        $keyword = isset($filters['q']) ? addcslashes($filters['q'], '%_\\') : null;

        $records = Ticket::query()
            ->visibleTo($request->user())
            ->with(['user', 'assignee', 'category', 'priority', 'status'])
            ->when($keyword, fn ($q) => $q->where(fn ($q) => $q
                ->where('ticket_code', 'like', "%{$keyword}%")
                ->orWhere('subject', 'like', "%{$keyword}%")))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->withStatus($status))
            ->when($filters['category_id'] ?? null, fn ($q, $id) => $q->where('category_id', $id))
            ->when($filters['priority_id'] ?? null, fn ($q, $id) => $q->where('priority_id', $id))
            ->createdBetween($filters['start'] ?? null, $filters['end'] ?? null)
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('tickets.index', [
            'records' => $records,
            'filters' => $filters,
            'categories' => Category::query()->orderBy('categories')->get(),
            'priorities' => Priority::query()->orderBy('id_priority')->get(),
            'statusOptions' => Status::query()->orderBy('id_status')->get(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Ticket::class);

        return view('tickets.create', [
            'categories' => Category::query()->orderBy('categories')->get(),
            'priorities' => Priority::query()->orderBy('id_priority')->get(),
        ]);
    }

    public function store(StoreTicketRequest $request, TicketService $service): RedirectResponse
    {
        $this->authorize('create', Ticket::class);

        $ticket = $service->create($request->user(), $request->ticketData(), $request->file('attachment'));

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('success', "Tiket {$ticket->ticket_code} berhasil dibuat!");
    }

    public function show(Request $request, Ticket $ticket): View
    {
        $this->authorize('view', $ticket);

        $user = $request->user();

        $ticket->load([
            'user.department', 'assignee.role', 'category', 'priority', 'status',
            'comments' => fn ($q) => $q->oldest()->with('user.role'),
            'logs' => fn ($q) => $q->oldest()->with('user'),
        ]);

        return view('tickets.show', [
            'role' => $user->roleKey(),
            'record' => $ticket,
            // Pilihan status yang sah dari status saat ini (tanpa pilihan jika user tidak berhak).
            'nextStatuses' => $user->can('updateStatus', $ticket) ? Status::TRANSITIONS[$ticket->status->status] : [],
            'can' => [
                'updateStatus' => $user->can('updateStatus', $ticket),
                'assign' => $user->can('assign', $ticket),
                'takeOver' => $user->can('takeOver', $ticket),
                'comment' => $user->can('comment', $ticket),
            ],
            'technicians' => $user->isAdmin()
                ? User::query()->whereHas('role', fn ($q) => $q->where('role', Role::IT_SUPPORT))->orderBy('name')->get()
                : collect(),
        ]);
    }
}
