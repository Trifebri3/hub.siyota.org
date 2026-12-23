<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Connection extends Model
{
    use HasUuids;

    protected $fillable = [
        'requester_core_user_id', 'addressee_core_user_id', 'source', 'status',
    ];
}
