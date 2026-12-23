<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class LocationPresence extends Model
{
    use HasUuids;

    protected $table = 'location_presence';

    protected $fillable = [
        'core_user_id', 'coarse_lat', 'coarse_lng', 'event_id', 'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
        ];
    }
}
