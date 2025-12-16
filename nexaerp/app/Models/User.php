<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;
    use HasUuids, SoftDeletes;

    /**
     * UUID primary keys.
     *
     * @var bool
     */
    public $incrementing = false;

    /**
     * @var string
     */
    protected $keyType = 'string';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'company_id',
        'branch_id',
        'department_id',
        'name',
        'email',
        'password',
        'timezone',
        'locale',
        'theme',
        'avatar_path',
        'notification_preferences',
        'last_login_at',
        'password_changed_at',
        'must_change_password',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'notification_preferences' => 'array',
        'last_login_at' => 'datetime',
        'password_changed_at' => 'datetime',
        'must_change_password' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_user')
            ->wherePivotNull('deleted_at')
            ->withPivot(['company_id', 'branch_id', 'department_id', 'assigned_by', 'deleted_at'])
            ->withTimestamps();
    }

    public function twoFactorAuthentication(): HasOne
    {
        return $this->hasOne(TwoFactorAuthentication::class);
    }

    public function hasRole(string $slug): bool
    {
        return $this->roles()->where('roles.slug', $slug)->exists();
    }

    /**
     * RBAC permission check with role hierarchy and wildcard slugs.
     */
    public function hasPermission(string $permissionSlug): bool
    {
        // Fast path: global super-admin role
        if ($this->hasRole(config('nexaerp.rbac.super_admin_role', 'super-admin'))) {
            return true;
        }

        $roleIds = $this->roleIdsWithAncestors();
        if ($roleIds === []) {
            return false;
        }

        $slugs = Permission::query()
            ->select('permissions.slug')
            ->join('permission_role', 'permission_role.permission_id', '=', 'permissions.id')
            ->whereIn('permission_role.role_id', $roleIds)
            ->whereNull('permissions.deleted_at')
            ->where('permissions.is_active', true)
            ->distinct()
            ->pluck('permissions.slug')
            ->all();

        if (in_array('*', $slugs, true) || in_array($permissionSlug, $slugs, true)) {
            return true;
        }

        foreach ($slugs as $slug) {
            if (str_ends_with($slug, '.*')) {
                $prefix = substr($slug, 0, -2);
                if ($permissionSlug === $prefix || str_starts_with($permissionSlug, $prefix.'.')) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @return array<int,string>
     */
    protected function roleIdsWithAncestors(): array
    {
        $roleIds = $this->roles()->pluck('roles.id')->all();
        if ($roleIds === []) {
            return [];
        }

        $all = array_fill_keys($roleIds, true);
        $queue = $roleIds;

        while ($queue !== []) {
            $parents = Role::query()
                ->whereIn('id', $queue)
                ->whereNotNull('parent_id')
                ->pluck('parent_id')
                ->all();

            $queue = [];
            foreach ($parents as $parentId) {
                if (! isset($all[$parentId])) {
                    $all[$parentId] = true;
                    $queue[] = $parentId;
                }
            }
        }

        return array_keys($all);
    }
}
