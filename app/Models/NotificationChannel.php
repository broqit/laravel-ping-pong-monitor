<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationChannel extends Model
{
    protected $fillable = [
        'type', 'name', 'config', 'is_enabled', 'notify_on_down', 'notify_on_recovery',
    ];

    protected $casts = [
        'config' => 'array',
        'is_enabled' => 'boolean',
        'notify_on_down' => 'boolean',
        'notify_on_recovery' => 'boolean',
    ];

    public function typeLabel(): string
    {
        return match ($this->type) {
            'email'   => 'Email',
            'slack'   => 'Slack',
            'telegram'=> 'Telegram',
            'discord' => 'Discord',
            'teams'   => 'Microsoft Teams',
            'webhook' => 'Webhook',
            default   => ucfirst($this->type),
        };
    }

    public function typeIcon(): string
    {
        return match ($this->type) {
            'email'   => 'envelope',
            'slack'   => 'chat-bubble-left-right',
            'telegram'=> 'paper-airplane',
            'discord' => 'chat-bubble-oval-left',
            'teams'   => 'rectangle-group',
            'webhook' => 'arrow-up-right',
            default   => 'bell',
        };
    }
}
