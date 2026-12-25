<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Notifikasi lonceng di sidebar (FR-13). Tabel buatan sendiri, bukan DatabaseNotification bawaan Laravel.
 */
class Notification extends Model
{
    use HasFactory;

    public const TYPE_ASSIGNED = 'assigned';

    public const TYPE_NEW_COMMENT = 'new_comment';

    public const TYPE_STATUS_CHANGED = 'status_changed';

    // Hanya created_at (PRD).
    public const UPDATED_AT = null;

    protected $table = 'notifications';

    protected $primaryKey = 'id_notification';

    protected $fillable = ['user_id', 'ticket_id', 'type', 'message', 'read_at'];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    /** Penerima. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id_user');
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class, 'ticket_id', 'id_ticket');
    }

    #[Scope]
    protected function unread(Builder $query): void
    {
        $query->whereNull('read_at');
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }
}
