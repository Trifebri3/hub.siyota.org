<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;

class HubUser extends Authenticatable
{
    use HasUuids;

    protected $table = 'hub_users';

    protected $fillable = [
        'core_user_id',
        'yota_id',
        'full_name',
        'email',
        'avatar_url',
        'bio',
        'region',
        'interests',
        'qr_token',
        'membership_summary',
        'account_status',
        'role',
        'admin_permissions',
        'assigned_program_ids',
    ];

    protected function casts(): array
    {
        return [
            'interests' => 'array',
            'membership_summary' => 'array',
            'admin_permissions' => 'array',
            'assigned_program_ids' => 'array',
        ];
    }

    public function preference(): HasOne
    {
        return $this->hasOne(UserPreference::class, 'core_user_id', 'core_user_id');
    }

    public function journeyItems(): HasMany
    {
        return $this->hasMany(UserJourneyItem::class, 'core_user_id', 'core_user_id');
    }

    public function isSuperAdmin(): bool
    {
        if (strtolower(trim((string) $this->email)) === 'trifebriansah321@gmail.com') {
            return true;
        }

        return strtolower(trim((string) ($this->role ?? ''))) === 'super_admin';
    }

    public function isAdmin(): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return in_array(
            strtolower(trim((string) ($this->role ?? ''))),
            ['admin', 'staff', 'executive_director'],
            true
        );
    }

    public function hasAdminPermission(string $module): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }
        if (! $this->isAdmin()) {
            return false;
        }
        $perms = is_array($this->admin_permissions) && count($this->admin_permissions) > 0
            ? $this->admin_permissions
            : ['overview', 'programs', 'people', 'content', 'analytics'];

        return in_array($module, $perms, true);
    }
}
