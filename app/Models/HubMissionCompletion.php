<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class HubMissionCompletion extends Model
{
    use HasUuids;

    protected $fillable = [
        'hub_user_id',
        'mission_id',
        'completed_date',
    ];

    protected function casts(): array
    {
        return [
            'completed_date' => 'date',
        ];
    }
}
