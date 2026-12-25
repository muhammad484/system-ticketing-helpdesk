<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssignTicketRequest;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TicketAssignmentController extends Controller
{
    /** Admin menugaskan tiket ke teknisi. */
    public function update(AssignTicketRequest $request, Ticket $ticket, TicketService $service): RedirectResponse
    {
        $this->authorize('assign', $ticket);

        $technician = User::query()->findOrFail($request->validated('assigned_id'));
        $service->assign($ticket, $request->user(), $technician);

        return back()->with('success', "Tiket ditugaskan kepada {$technician->name}.");
    }

    /** Teknisi mengambil alih tiket yang belum ditangani. */
    public function takeOver(Request $request, Ticket $ticket, TicketService $service): RedirectResponse
    {
        $this->authorize('takeOver', $ticket);

        $service->takeOver($ticket, $request->user());

        return back()->with('success', 'Tiket berhasil diambil alih.');
    }
}
