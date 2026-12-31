<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SiagaCheckin extends Model
{
    use HasUuids;

    protected $fillable = [
        'hub_user_id',
        'checkin_date',
        'status',
        'notes',
        'bag_checklist',
        'p3k_checklist',
        'home_plan_private',
        'quiz_score',
    ];

    protected function casts(): array
    {
        return [
            'checkin_date' => 'date',
            'bag_checklist' => 'array',
            'p3k_checklist' => 'array',
            'home_plan_private' => 'array',
            'quiz_score' => 'integer',
        ];
    }

    public function hubUser(): BelongsTo
    {
        return $this->belongsTo(HubUser::class, 'hub_user_id');
    }
}
