<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HubEmailCampaign extends Model
{
    use HasUuids;

    protected $table = 'hub_email_campaigns';

    protected $fillable = [
        'type',
        'badge_label',
        'subject',
        'body_html',
        'target_audience',
        'target_filter',
        'cta_label',
        'cta_url',
        'total_recipients',
        'sent_count',
        'failed_count',
        'status',
        'created_by_user_id',
        'created_by_name',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'target_filter' => 'array',
            'sent_at' => 'datetime',
        ];
    }

    public function logs(): HasMany
    {
        return $this->hasMany(HubEmailLog::class, 'campaign_id');
    }
}
