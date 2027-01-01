<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HubPublicationCollaborator extends Model
{
    protected $fillable = [
        'hub_publication_id',
        'hub_user_id',
        'role',
        'status',
    ];

    public function publication(): BelongsTo
    {
        return $this->belongsTo(HubPublication::class, 'hub_publication_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(HubUser::class, 'hub_user_id');
    }
}
