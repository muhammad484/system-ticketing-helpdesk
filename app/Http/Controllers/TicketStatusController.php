<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateTicketStatusRequest;
use App\Models\Ticket;
use App\Services\TicketService;
use Illuminate\Http\RedirectResponse;

class TicketStatusController extends Controller
{
    public function update(UpdateTicketStatusRequest $request, Ticket $ticket, TicketService $service): RedirectResponse
    {
        $this->authorize('updateStatus', $ticket);

        $ticket = $service->changeStatus($ticket, $request->user(), $request->validated('status'));

        return back()->with('success', "Status tiket diubah menjadi {$ticket->status->status}.");
    }
}
