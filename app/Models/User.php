<?php

namespace App\Models;

use App\Services\AccessControl\UserPermissionCacheService;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Contracts\Permission as PermissionContract;
use Spatie\Permission\Traits\HasRoles;
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;
    use HasRoles {
        checkPermissionTo as protected traitCheckPermissionTo;
    }

    protected string $guard_name = 'web';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'phone',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Check permission using the Redis-backed per-user permission cache.
     *
     * @param  string|int|PermissionContract|\BackedEnum  $permission
     */
    public function checkPermissionTo($permission, $guardName = null): bool
    {
        $effectiveGuard = $guardName ?? $this->guard_name;

        if ($effectiveGuard === $this->guard_name) {
            if ($permission instanceof \BackedEnum) {
                $permission = (string) $permission->value;
            } elseif ($permission instanceof PermissionContract) {
                $permission = $permission->name;
            }

            if (is_string($permission)) {
                return app(UserPermissionCacheService::class)->hasPermission($this, $permission);
            }
        }

        return $this->traitCheckPermissionTo($permission, $guardName);
    }
}
