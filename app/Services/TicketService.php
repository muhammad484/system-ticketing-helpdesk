<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Status;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\TicketLog;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Seluruh logika bisnis tiket: pembuatan, penugasan, ambil alih, perubahan status, dan komentar.
 * Setiap operasi menulis log (FR-07) dan notifikasi (FR-13) dalam transaksi yang sama.
 */
class TicketService
{
    private const CODE_RETRIES = 5;

    public function __construct(private readonly TicketCodeGenerator $codes) {}

    /**
     * @param  array{subject: string, category_id: int, priority_id: int, description: string}  $data
     */
    public function create(User $requester, array $data, ?UploadedFile $attachment = null): Ticket
    {
        $path = $attachment?->store('tickets', 'public');

        try {
            $ticket = $this->retryOnCodeCollision(fn () => DB::transaction(function () use ($requester, $data, $path) {
                $ticket = Ticket::create([
                    'ticket_code' => $this->codes->next(),
                    'user_id' => $requester->getKey(),
                    'category_id' => $data['category_id'],
                    'subject' => $data['subject'],
                    'description' => $data['description'],
                    'priority_id' => $data['priority_id'],
                    'status_id' => Status::query()->where('status', Status::OPEN)->value('id_status'),
                    'attachment' => $path,
                ]);

                $this->log($ticket, $requester, "Tiket dibuat oleh {$requester->name}");

                return $ticket;
            }));
        } catch (Throwable $e) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }

            throw $e;
        }

        return $ticket;
    }

    /** Admin menugaskan tiket ke teknisi. Tiket Open otomatis menjadi In Progress. */
    public function assign(Ticket $ticket, User $actor, User $technician): Ticket
    {
        return DB::transaction(function () use ($ticket, $actor, $technician) {
            $ticket = $this->lock($ticket);
            $this->guardNotClosed($ticket);

            $ticket->forceFill(['assigned_id' => $technician->getKey()])->save();
            $this->log($ticket, $actor, "Tiket ditugaskan kepada {$technician->name} oleh {$actor->name}");
            $this->notify($technician, $actor, $ticket, Notification::TYPE_ASSIGNED, "Tiket {$ticket->ticket_code} ditugaskan kepada Anda");

            if ($ticket->status->status === Status::OPEN) {
                $this->applyStatus($ticket, Status::IN_PROGRESS, $actor);
            }

            return $ticket->refresh();
        });
    }

    /** Teknisi mengambil alih tiket yang belum punya penanggung jawab. */
    public function takeOver(Ticket $ticket, User $actor): Ticket
    {
        return DB::transaction(function () use ($ticket, $actor) {
            $ticket = $this->lock($ticket);
            $this->guardNotClosed($ticket);

            if ($ticket->assigned_id !== null) {
                throw ValidationException::withMessages(['ticket' => 'Tiket ini sudah ditangani oleh teknisi lain.']);
            }

            $ticket->forceFill(['assigned_id' => $actor->getKey()])->save();
            $this->log($ticket, $actor, "Tiket diambil alih oleh {$actor->name}");

            if ($ticket->status->status === Status::OPEN) {
                $this->applyStatus($ticket, Status::IN_PROGRESS, $actor);
            }

            return $ticket->refresh();
        });
    }

    /** Ubah status mengikuti aturan transisi pada Status::TRANSITIONS. */
    public function changeStatus(Ticket $ticket, User $actor, string $target): Ticket
    {
        return DB::transaction(function () use ($ticket, $actor, $target) {
            $ticket = $this->lock($ticket);
            $current = $ticket->status;

            if (! $current->canTransitionTo($target)) {
                throw ValidationException::withMessages([
                    'status' => "Status tidak dapat diubah dari {$current->status} menjadi {$target}.",
                ]);
            }

            // Tiket Open yang mulai dikerjakan harus punya penanggung jawab.
            if ($current->status === Status::OPEN && $ticket->assigned_id === null) {
                if (! $actor->isItSupport()) {
                    throw ValidationException::withMessages([
                        'status' => 'Tugaskan tiket ke teknisi terlebih dahulu sebelum mengubah status.',
                    ]);
                }

                $ticket->forceFill(['assigned_id' => $actor->getKey()])->save();
                $this->log($ticket, $actor, "Tiket diambil alih oleh {$actor->name}");
            }

            $this->applyStatus($ticket, $target, $actor);

            return $ticket->refresh();
        });
    }

    public function addComment(Ticket $ticket, User $author, string $message, ?UploadedFile $attachment = null): TicketComment
    {
        $path = $attachment?->store('comments', 'public');

        try {
            return DB::transaction(function () use ($ticket, $author, $message, $path) {
                $ticket = $this->lock($ticket);
                $this->guardNotClosed($ticket);

                $comment = TicketComment::create([
                    'ticket_id' => $ticket->getKey(),
                    'user_id' => $author->getKey(),
                    'message' => $message,
                    'attachment' => $path,
                ]);

                foreach ($this->counterparts($ticket, $author) as $recipient) {
                    $this->notify($recipient, $author, $ticket, Notification::TYPE_NEW_COMMENT, "Komentar baru pada tiket {$ticket->ticket_code}");
                }

                return $comment;
            });
        } catch (Throwable $e) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }

            throw $e;
        }
    }

    /**
     * Auto-close (FR-11): tutup tiket Resolved yang melewati batas konfirmasi 48 jam.
     * Kondisi diperiksa ulang setelah lock agar aman jika dijalankan bersamaan.
     */
    public function closeAutomatically(Ticket $ticket): bool
    {
        return DB::transaction(function () use ($ticket) {
            $ticket = $this->lock($ticket);

            $due = $ticket->status->status === Status::RESOLVED
                && $ticket->resolved_at !== null
                && $ticket->resolved_at->lte(now()->subHours(Ticket::AUTO_CLOSE_HOURS));

            if (! $due) {
                return false;
            }

            $closed = Status::query()->where('status', Status::CLOSED)->firstOrFail();
            $ticket->forceFill(['status_id' => $closed->getKey()])->save();

            // Aksi sistem: user_id log dikosongkan.
            $this->log($ticket, null, 'Ditutup otomatis oleh sistem (melewati batas konfirmasi 48 jam)');

            foreach (collect([$ticket->user, $ticket->assignee])->filter()->unique(fn (User $u) => $u->getKey()) as $recipient) {
                Notification::create([
                    'user_id' => $recipient->getKey(),
                    'ticket_id' => $ticket->getKey(),
                    'type' => Notification::TYPE_STATUS_CHANGED,
                    'message' => "Tiket {$ticket->ticket_code} ditutup otomatis oleh sistem",
                ]);
            }

            return true;
        });
    }

    // ---- Internal ----

    /** Terapkan perubahan status + resolved_at + log + notifikasi. Dipanggil di dalam transaksi. */
    private function applyStatus(Ticket $ticket, string $target, User $actor): void
    {
        $from = $ticket->status->status;
        $to = Status::query()->where('status', $target)->firstOrFail();

        $attributes = ['status_id' => $to->getKey()];

        if ($target === Status::RESOLVED) {
            $attributes['resolved_at'] = now();
        } elseif ($from === Status::RESOLVED && $target !== Status::CLOSED) {
            $attributes['resolved_at'] = null;
        }

        $ticket->forceFill($attributes)->save();
        $ticket->setRelation('status', $to);

        $label = $actor->isAdmin() ? 'administrator' : 'teknisi';
        $this->log($ticket, $actor, "Status diubah dari {$from} menjadi {$target} oleh {$label} ({$actor->name})");

        foreach ($this->counterparts($ticket, $actor) as $recipient) {
            $this->notify($recipient, $actor, $ticket, Notification::TYPE_STATUS_CHANGED, "Status tiket {$ticket->ticket_code} diubah menjadi {$target}");
        }
    }

    /** Pelapor dan penanggung jawab, tanpa pelaku aksi dan tanpa duplikat. */
    private function counterparts(Ticket $ticket, User $actor)
    {
        return collect([$ticket->user, $ticket->assignee])
            ->filter()
            ->reject(fn (User $u) => $u->is($actor))
            ->unique(fn (User $u) => $u->getKey());
    }

    private function lock(Ticket $ticket): Ticket
    {
        return Ticket::query()
            ->with(['status', 'user', 'assignee', 'priority'])
            ->lockForUpdate()
            ->findOrFail($ticket->getKey());
    }

    private function guardNotClosed(Ticket $ticket): void
    {
        if ($ticket->isClosed()) {
            throw ValidationException::withMessages(['ticket' => 'Tiket sudah Closed dan bersifat read-only.']);
        }
    }

    private function log(Ticket $ticket, ?User $actor, string $action): void
    {
        TicketLog::create([
            'ticket_id' => $ticket->getKey(),
            'user_id' => $actor?->getKey(),
            'action' => $action,
        ]);
    }

    private function notify(User $to, User $actor, Ticket $ticket, string $type, string $message): void
    {
        if ($to->is($actor)) {
            return;
        }

        Notification::create([
            'user_id' => $to->getKey(),
            'ticket_id' => $ticket->getKey(),
            'type' => $type,
            'message' => $message,
        ]);
    }

    private function retryOnCodeCollision(callable $callback): mixed
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return $callback();
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt >= self::CODE_RETRIES) {
                    throw $e;
                }
            }
        }
    }
}
