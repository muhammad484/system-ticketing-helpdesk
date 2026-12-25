<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    use HasFactory;

    protected $table = 'tickets';

    protected $primaryKey = 'id_ticket';

    protected $fillable = [
        'ticket_code',
        'user_id',
        'assigned_id',
        'category_id',
        'subject',
        'description',
        'priority_id',
        'status_id',
        'attachment',
        'resolved_at',
    ];

    /** Batas konfirmasi sebelum Resolved ditutup otomatis (FR-11). */
    public const AUTO_CLOSE_HOURS = 48;

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }

    /** Route model binding memakai kode tiket: /tickets/{ticket_code}. */
    public function getRouteKeyName(): string
    {
        return 'ticket_code';
    }

    // ---- Relasi ----

    /** Pelapor. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id_user');
    }

    /** Teknisi yang menangani (nullable). */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_id', 'id_user');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id', 'id_categories');
    }

    public function priority(): BelongsTo
    {
        return $this->belongsTo(Priority::class, 'priority_id', 'id_priority');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(Status::class, 'status_id', 'id_status');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TicketComment::class, 'ticket_id', 'id_ticket');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(TicketLog::class, 'ticket_id', 'id_ticket');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'ticket_id', 'id_ticket');
    }

    // ---- Scope ----

    /** Batasi tiket yang boleh dilihat per role (user: miliknya; teknisi: ditugaskan/Open; admin: semua). */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        if ($user->isAdmin()) {
            return;
        }

        if ($user->isItSupport()) {
            $query->where(function (Builder $q) use ($user) {
                $q->where('assigned_id', $user->getKey())
                    ->orWhereHas('status', fn (Builder $s) => $s->where('status', Status::OPEN));
            });

            return;
        }

        $query->where('user_id', $user->getKey());
    }

    #[Scope]
    protected function withStatus(Builder $query, string $status): void
    {
        $query->whereHas('status', fn (Builder $s) => $s->where('status', $status));
    }

    #[Scope]
    protected function createdBetween(Builder $query, ?string $from, ?string $to): void
    {
        $query->when($from, fn (Builder $q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn (Builder $q) => $q->whereDate('created_at', '<=', $to));
    }

    /** Tiket Resolved yang sudah melewati batas konfirmasi 48 jam (kandidat auto-close). */
    #[Scope]
    protected function dueForAutoClose(Builder $query): void
    {
        $query->withStatus(Status::RESOLVED)
            ->where('resolved_at', '<=', now()->subHours(self::AUTO_CLOSE_HOURS));
    }

    // ---- SLA / Durasi (FR-12) ----

    public function slaDeadline(): CarbonInterface
    {
        return $this->created_at->copy()->addHours($this->priority->slaHours());
    }

    /** Durasi dalam detik: sampai resolved_at, atau berjalan hingga sekarang. */
    public function durationInSeconds(): int
    {
        return (int) $this->created_at->diffInSeconds($this->resolved_at ?? now(), true);
    }

    public function isSlaBreached(): bool
    {
        return ($this->resolved_at ?? now())->greaterThan($this->slaDeadline());
    }

    public function isClosed(): bool
    {
        return $this->status?->status === Status::CLOSED;
    }
}
