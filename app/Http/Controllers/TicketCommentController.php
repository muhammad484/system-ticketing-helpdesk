<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCommentRequest;
use App\Models\Ticket;
use App\Services\TicketService;
use Illuminate\Http\RedirectResponse;

class TicketCommentController extends Controller
{
    public function store(StoreCommentRequest $request, Ticket $ticket, TicketService $service): RedirectResponse
    {
        $this->authorize('comment', $ticket);

        $service->addComment(
            $ticket,
            $request->user(),
            $request->validated('comment'),
            $request->file('attachment'),
        );

        return back()->with('success', 'Pesan berhasil dikirim.');
    }
}
