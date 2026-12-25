<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /** 20 notifikasi terbaru milik user login beserta jumlah yang belum dibaca (untuk lonceng di sidebar). */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'unread_count' => $user->notifications()->unread()->count(),
            'notifications' => $user->notifications()
                ->with('ticket:id_ticket,ticket_code')
                ->latest('created_at')
                ->limit(20)
                ->get()
                ->map(fn (Notification $n) => [
                    'id' => $n->getKey(),
                    'type' => $n->type,
                    'message' => $n->message,
                    'ticket_code' => $n->ticket?->ticket_code,
                    'is_read' => $n->isRead(),
                    'created_at' => $n->created_at->toIso8601String(),
                ]),
        ]);
    }

    /** Tandai satu notifikasi dibaca lalu buka tiket terkait. */
    public function read(Request $request, Notification $notification): RedirectResponse
    {
        abort_unless($notification->user_id === $request->user()->getKey(), 403);

        if (! $notification->isRead()) {
            $notification->forceFill(['read_at' => now()])->save();
        }

        return redirect()->route('tickets.show', $notification->ticket);
    }

    public function markAllRead(Request $request): RedirectResponse|JsonResponse
    {
        $request->user()->notifications()->unread()->update(['read_at' => now()]);

        return $request->expectsJson()
            ? response()->json(['unread_count' => 0])
            : back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
