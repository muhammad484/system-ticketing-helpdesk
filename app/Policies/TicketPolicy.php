<?php

namespace App\Policies;

use App\Models\Status;
use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    /** Semua role boleh membuka daftar; isinya dibatasi lewat scope visibleTo. */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Admin: semua. IT Support: ditugaskan padanya atau berstatus Open.
     * User: hanya tiket miliknya.
     */
    public function view(User $user, Ticket $ticket): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isItSupport()) {
            return $ticket->assigned_id === $user->getKey()
                || $ticket->status?->status === Status::OPEN;
        }

        return $ticket->user_id === $user->getKey();
    }

    public function create(User $user): bool
    {
        return true;
    }

    /** Ubah status: hanya Admin/IT Support yang bisa melihat tiketnya, dan tiket belum Closed. */
    public function updateStatus(User $user, Ticket $ticket): bool
    {
        return $user->isStaff() && ! $ticket->isClosed() && $this->view($user, $ticket);
    }

    /** Menugaskan ke teknisi: hanya Admin, tiket belum Closed. */
    public function assign(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin() && ! $ticket->isClosed();
    }

    /** Ambil alih: teknisi (atau admin) untuk tiket yang belum punya penanggung jawab. */
    public function takeOver(User $user, Ticket $ticket): bool
    {
        return $user->isStaff()
            && $ticket->assigned_id === null
            && ! $ticket->isClosed()
            && $this->view($user, $ticket);
    }

    /** Komentar: pihak yang boleh melihat tiket, selama belum Closed (read-only). */
    public function comment(User $user, Ticket $ticket): bool
    {
        return ! $ticket->isClosed() && $this->view($user, $ticket);
    }
}
