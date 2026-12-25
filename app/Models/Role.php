<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    use HasFactory;

    public const ADMIN = 'Admin';

    public const IT_SUPPORT = 'IT Support';

    public const USER = 'User';

    protected $table = 'roles';

    protected $primaryKey = 'id_role';

    public $timestamps = false;

    protected $fillable = ['role'];

    /** Role inti yang dipakai logika RBAC; tidak boleh diubah namanya atau dihapus. */
    public function isProtected(): bool
    {
        return in_array($this->role, [self::ADMIN, self::IT_SUPPORT, self::USER], true);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'role_id', 'id_role');
    }
}
