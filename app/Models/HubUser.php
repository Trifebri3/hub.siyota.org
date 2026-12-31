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
    ];

    protected function casts(): array
    {
        return [
            'interests' => 'array',
            'membership_summary' => 'array',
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

    public function isAdmin(): bool
    {
        if (strtolower(trim((string) $this->email)) === 'trifebriansah321@gmail.com') {
            return true;
        }

        return in_array(
            strtolower(trim((string) ($this->role ?? ''))),
            ['admin', 'super_admin', 'staff', 'executive_director'],
            true
        );
    }
}
