<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HubProgramConfig extends Model
{
    use HasUuids;

    protected $fillable = [
        'event_id', 'division', 'phase', 'selection_mode',
        'reg_fields', 'journey_steps', 'onboarding_config',
        'attendance_config', 'gamification_config', 'communication_config',
        'certificate_config', 'team_access',
    ];

    protected function casts(): array
    {
        return [
            'reg_fields' => 'array',
            'journey_steps' => 'array',
            'onboarding_config' => 'array',
            'attendance_config' => 'array',
            'gamification_config' => 'array',
            'communication_config' => 'array',
            'certificate_config' => 'array',
            'team_access' => 'array',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}
