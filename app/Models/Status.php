<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Status extends Model
{
    use HasFactory;

    public const OPEN = 'Open';

    public const IN_PROGRESS = 'In Progress';

    public const PENDING = 'Pending';

    public const RESOLVED = 'Resolved';

    public const CLOSED = 'Closed';

    protected $table = 'status';

    protected $primaryKey = 'id_status';

    public $timestamps = false;

    protected $fillable = ['status'];

    /**
     * Transisi status yang sah (Siklus Hidup Tiket, PRD bagian 3).
     * Closed bersifat read-only sehingga tidak punya transisi keluar.
     */
    public const TRANSITIONS = [
        self::OPEN => [self::IN_PROGRESS],
        self::IN_PROGRESS => [self::PENDING, self::RESOLVED],
        self::PENDING => [self::IN_PROGRESS, self::RESOLVED],
        self::RESOLVED => [self::IN_PROGRESS, self::PENDING, self::CLOSED],
        self::CLOSED => [],
    ];

    /** Status inti yang dipakai alur tiket; tidak boleh diubah namanya atau dihapus. */
    public function isProtected(): bool
    {
        return array_key_exists($this->status, self::TRANSITIONS);
    }

    public function canTransitionTo(string $target): bool
    {
        return in_array($target, self::TRANSITIONS[$this->status] ?? [], true);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'status_id', 'id_status');
    }
}
