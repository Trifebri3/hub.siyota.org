<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class RegistrationApplication extends Model
{
    use HasUuids;

    protected $fillable = [
        'core_user_id', 'application_type', 'organization_id',
        'motivation', 'skills', 'status', 'reviewed_by', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'skills' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }
}
