<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HubEmailSetting extends Model
{
    protected $table = 'hub_email_settings';

    protected $fillable = [
        'auto_notify_events',
        'auto_notify_programs',
        'auto_notify_classes',
        'auto_notify_challenges',
        'sender_name',
        'reply_to_email',
    ];

    protected function casts(): array
    {
        return [
            'auto_notify_events' => 'boolean',
            'auto_notify_programs' => 'boolean',
            'auto_notify_classes' => 'boolean',
            'auto_notify_challenges' => 'boolean',
        ];
    }
}
