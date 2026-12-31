<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class EcosystemSyncEvent extends Model
{
    use HasUuids;

    protected $fillable = [
        'idempotency_key', 'source_platform', 'event_type',
        'global_user_id', 'program_id', 'payload',
        'status', 'attempts', 'error_message', 'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'processed_at' => 'datetime',
        ];
    }
}
