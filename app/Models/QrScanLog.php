<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class QrScanLog extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $fillable = [
        'scanner_core_user_id', 'scanned_core_user_id', 'context_event_id', 'scanned_at',
    ];

    protected function casts(): array
    {
        return [
            'scanned_at' => 'datetime',
        ];
    }
}
