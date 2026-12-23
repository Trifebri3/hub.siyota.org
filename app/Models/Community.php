<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Community extends Model
{
    use HasUuids;

    protected $fillable = [
        'name', 'slug', 'pillar', 'visibility',
        'description', 'region', 'status', 'created_by',
    ];
}
