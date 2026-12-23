<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class UserPreference extends Model
{
    use HasUuids;

    protected $fillable = [
        'core_user_id', 'nearby_visible', 'allow_dm_from',
        'show_journey_publicly', 'notification_settings',
    ];

    protected function casts(): array
    {
        return [
            'nearby_visible' => 'boolean',
            'show_journey_publicly' => 'boolean',
            'notification_settings' => 'array',
        ];
    }
}
