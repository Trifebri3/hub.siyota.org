<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HubPublication extends Model
{
    protected $fillable = [
        'author_user_id',
        'core_user_id',
        'author_name',
        'author_yota_id',
        'kind',
        'is_official',
        'source_type',
        'source_id',
        'source_title',
        'title',
        'summary',
        'content',
        'scientific_sections',
        'banner_url',
        'status',
        'reviewer_notes',
        'revision_logs',
        'reviewed_by',
        'reviewed_at',
        'public_slug',
        'public_url',
    ];

    protected $casts = [
        'is_official' => 'boolean',
        'scientific_sections' => 'array',
        'revision_logs' => 'array',
        'reviewed_at' => 'datetime',
    ];

    public function collaborators(): HasMany
    {
        return $this->hasMany(HubPublicationCollaborator::class, 'hub_publication_id');
    }

    public function collaboratorUsers(): BelongsToMany
    {
        return $this->belongsToMany(HubUser::class, 'hub_publication_collaborators', 'hub_publication_id', 'hub_user_id')
            ->withPivot(['role', 'status'])
            ->withTimestamps();
    }
}
