<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\RoutesNotifications;

#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    // Hanya notify() untuk email reset password. Trait Notifiable penuh tidak dipakai karena
    // relasi notifications() bawaannya bentrok dengan tabel notifications milik aplikasi (PRD).
    use RoutesNotifications;

    // Tabel users hanya memiliki created_at (PRD), tanpa updated_at.
    public const UPDATED_AT = null;

    protected $table = 'users';

    protected $primaryKey = 'id_user';

    protected $fillable = ['name', 'email', 'password', 'role_id', 'department_id'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id', 'id_role');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id', 'id_department');
    }

    /** Tiket yang dilaporkan user ini. */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'user_id', 'id_user');
    }

    /** Tiket yang ditugaskan/diambil alih teknisi ini. */
    public function assignedTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'assigned_id', 'id_user');
    }

    public function ticketComments(): HasMany
    {
        return $this->hasMany(TicketComment::class, 'user_id', 'id_user');
    }

    public function ticketLogs(): HasMany
    {
        return $this->hasMany(TicketLog::class, 'user_id', 'id_user');
    }

    /** Notifikasi lonceng milik user (tabel buatan sendiri, bukan Laravel Notifiable). */
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'user_id', 'id_user');
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role?->role, $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(Role::ADMIN);
    }

    public function isItSupport(): bool
    {
        return $this->hasRole(Role::IT_SUPPORT);
    }

    /** Kunci role untuk view: admin | it_support | user. */
    public function roleKey(): string
    {
        return match ($this->role?->role) {
            Role::ADMIN => 'admin',
            Role::IT_SUPPORT => 'it_support',
            default => 'user',
        };
    }

    /** Admin dan IT Support boleh mengelola tiket (ubah status, dsb). */
    public function isStaff(): bool
    {
        return $this->hasRole(Role::ADMIN, Role::IT_SUPPORT);
    }
}
