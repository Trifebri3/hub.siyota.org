<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Report extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $fillable = [
        'reporter_core_user_id', 'target_type', 'target_id',
        'reason', 'details', 'status',
    ];
}
