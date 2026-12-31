<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class UserSkillsPassport extends Model
{
    use HasUuids;

    protected $fillable = [
        'core_user_id', 'skill_name', 'score', 'source_platform', 'verified_count',
    ];
}
