<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketLog extends Model
{
    use HasFactory;

    // Hanya created_at (PRD).
    public const UPDATED_AT = null;

    protected $table = 'ticket_logs';

    protected $primaryKey = 'id_ticket_log';

    protected $fillable = ['ticket_id', 'user_id', 'action'];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class, 'ticket_id', 'id_ticket');
    }

    /** Pelaku; null untuk aksi sistem (auto-close). */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id_user');
    }
}
