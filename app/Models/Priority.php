<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Priority extends Model
{
    use HasFactory;

    public const LOW = 'Low';

    public const MEDIUM = 'Medium';

    public const HIGH = 'High';

    public const URGENT = 'Urgent';

    /** Target SLA maksimal penyelesaian (jam) per prioritas (FR-12). */
    public const SLA_HOURS = [
        self::URGENT => 4,
        self::HIGH => 8,
        self::MEDIUM => 24,
        self::LOW => 48,
    ];

    protected $table = 'priority';

    protected $primaryKey = 'id_priority';

    public $timestamps = false;

    protected $fillable = ['priority'];

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'priority_id', 'id_priority');
    }

    public function slaHours(): int
    {
        return self::SLA_HOURS[$this->priority] ?? self::SLA_HOURS[self::MEDIUM];
    }
}
