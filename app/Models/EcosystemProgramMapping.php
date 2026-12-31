<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EcosystemProgramMapping extends Model
{
    use HasUuids;

    protected $fillable = [
        'event_id', 'os_connected', 'os_project_id', 'os_project_name',
        'edu_connected', 'edu_course_id', 'edu_course_name',
        'edu_required_before_impl', 'sync_categories',
    ];

    protected function casts(): array
    {
        return [
            'os_connected' => 'boolean',
            'edu_connected' => 'boolean',
            'edu_required_before_impl' => 'boolean',
            'sync_categories' => 'array',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}
