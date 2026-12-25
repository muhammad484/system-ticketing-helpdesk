<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketComment extends Model
{
    use HasFactory;

    // Hanya created_at (PRD).
    public const UPDATED_AT = null;

    protected $table = 'ticket_comments';

    protected $primaryKey = 'id_ticket_comment';

    protected $fillable = ['ticket_id', 'user_id', 'message', 'attachment'];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class, 'ticket_id', 'id_ticket');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id_user');
    }
}
