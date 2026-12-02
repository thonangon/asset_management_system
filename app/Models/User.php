<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'email_verified_at', 'status'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{

    use HasApiTokens, HasFactory, Notifiable, HasRoles {
        getAllPermissions as protected getRoleAndDirectPermissions;
        hasPermissionTo as protected hasPermissionToWithoutOverrides;
    }

    public const PERMISSION_OVERRIDE_ALLOW = 'allow';
    public const PERMISSION_OVERRIDE_DENY = 'deny';

    protected $guard_name = 'sanctum';

    protected $fillable = [
        'name',
        'email',
        'password',
        'email_verified_at',
        'must_reset_password',
        'status',
        'EmployeeID',
        'username',
        'role_id',
    ];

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
            'password' => 'hashed',
        ];
    }

    public function permissionOverrides(): BelongsToMany
    {
        return $this->belongsToMany(
            Permission::class,
            'user_permission_overrides',
            'user_id',
            'permission_id',
        )->withPivot('effect');
    }

    public function hasPermissionTo($permission, ?string $guardName = null): bool
    {
        $permission = $this->filterPermission($permission, $guardName);
        $override = $this->permissionOverrides
            ->firstWhere($permission->getKeyName(), $permission->getKey());

        if ($override !== null) {
            return $override->pivot->effect === self::PERMISSION_OVERRIDE_ALLOW;
        }

        return $this->hasPermissionToWithoutOverrides($permission, $guardName);
    }

    public function getAllPermissions(): Collection
    {
        $permissions = $this->getAllPermissionsWithoutOverrides();

        foreach ($this->permissionOverrides as $override) {
            $permissions = $permissions
                ->reject(fn (Permission $permission) => $permission->is($override));

            if ($override->pivot->effect === self::PERMISSION_OVERRIDE_ALLOW) {
                $permissions->push($override);
            }
        }

        return $permissions->sort()->values();
    }

    public function getAllPermissionsWithoutOverrides(): Collection
    {
        return $this->getRoleAndDirectPermissions();
    }

    public function setPermissionOverride(Permission $permission, string $effect): void
    {
        if (! in_array($effect, [self::PERMISSION_OVERRIDE_ALLOW, self::PERMISSION_OVERRIDE_DENY], true)) {
            throw new \InvalidArgumentException('Permission override effect must be allow or deny.');
        }

        $this->permissionOverrides()->syncWithoutDetaching([
            $permission->getKey() => ['effect' => $effect],
        ]);
        $this->unsetRelation('permissionOverrides');
        $this->forgetWildcardPermissionIndex();
    }

    public function syncPermissionOverrides(array $overrides): void
    {
        $this->permissionOverrides()->sync($overrides);
        $this->unsetRelation('permissionOverrides');
        $this->forgetWildcardPermissionIndex();
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'EmployeeID', 'id');
    }

}
