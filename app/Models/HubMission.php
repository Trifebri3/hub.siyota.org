<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class HubMission extends Model
{
    use HasUuids;

    protected $fillable = [
        'title',
        'category',
        'xp_reward',
        'target_url',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'xp_reward' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
