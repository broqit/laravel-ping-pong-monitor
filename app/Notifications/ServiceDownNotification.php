<?php

namespace App\Notifications;

use App\Models\ServiceCheck;
use App\Services\Monitor\CheckResultDTO;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Messages\SlackMessage;
use Illuminate\Notifications\Notification;

class ServiceDownNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly ServiceCheck $check,
        public readonly CheckResultDTO $result,
    ) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $env = $this->check->environment->name;
        $service = $this->check->service->name;
        $checkName = $this->check->name;

        return (new MailMessage)
            ->error()
            ->subject("🔴 [{$env}] {$service} / {$checkName} is DOWN")
            ->greeting("Service Down Alert")
            ->line("**{$service} / {$checkName}** on **{$env}** is not responding.")
            ->line("**Error:** " . ($this->result->message ?? 'Unknown error'))
            ->when($this->result->responseTimeMs !== null, fn ($m) => $m->line("**Response time:** {$this->result->responseTimeMs}ms"))
            ->line("**Time:** " . now()->toDateTimeString())
            ->action('View Dashboard', url('/dashboard'))
            ->line('You will receive another notification when the service recovers.');
    }

    public function toSlack($notifiable): SlackMessage
    {
        $env = $this->check->environment->name;
        $service = $this->check->service->name;
        $checkName = $this->check->name;

        return (new SlackMessage)
            ->error()
            ->content("🔴 *[{$env}] {$service} / {$checkName}* is DOWN")
            ->attachment(function ($attachment) {
                $attachment
                    ->title('Error Details')
                    ->fields([
                        'Service' => $this->check->service->name,
                        'Check' => $this->check->name,
                        'Environment' => $this->check->environment->name,
                        'Error' => $this->result->message ?? 'Unknown',
                        'Time' => now()->toDateTimeString(),
                    ]);
            });
    }

    public function toWebhookPayload(string $type): array
    {
        $env = $this->check->environment->name;
        $service = $this->check->service->name;
        $checkName = $this->check->name;
        $error = $this->result->message ?? 'Unknown error';

        if ($type === 'discord') {
            return [
                'embeds' => [[
                    'title' => "🔴 Service Down: {$service} / {$checkName}",
                    'description' => "**Environment:** {$env}\n**Error:** {$error}",
                    'color' => 15158332, // red
                    'timestamp' => now()->toIso8601String(),
                ]],
            ];
        }

        return [
            'event' => 'service_down',
            'service' => $service,
            'check' => $checkName,
            'environment' => $env,
            'error' => $error,
            'response_time_ms' => $this->result->responseTimeMs,
            'timestamp' => now()->toIso8601String(),
        ];
    }

    public function toTelegramText(): string
    {
        $env = $this->check->environment->name;
        $service = $this->check->service->name;
        $checkName = $this->check->name;
        $error = $this->result->message ?? 'Unknown error';

        return "🔴 <b>Service DOWN</b>\n\n"
            . "<b>Service:</b> {$service}\n"
            . "<b>Check:</b> {$checkName}\n"
            . "<b>Environment:</b> {$env}\n"
            . "<b>Error:</b> {$error}\n"
            . "<b>Time:</b> " . now()->toDateTimeString();
    }

    public function toTeamsPayload(): array
    {
        $env = $this->check->environment->name;
        $service = $this->check->service->name;
        $checkName = $this->check->name;
        $error = $this->result->message ?? 'Unknown error';

        return [
            '@type'      => 'MessageCard',
            '@context'   => 'https://schema.org/extensions',
            'themeColor' => 'FF0000',
            'summary'    => "Service Down: {$service} / {$checkName}",
            'sections'   => [
                [
                    'activityTitle'    => "🔴 Service Down: **{$service} / {$checkName}**",
                    'activitySubtitle' => "Environment: **{$env}**",
                    'activityImage'    => 'https://raw.githubusercontent.com/microsoft/fluentui-system-icons/main/assets/Error%20Circle/SVG/ic_fluent_error_circle_24_filled.svg',
                    'facts'            => [
                        ['name' => 'Service',     'value' => $service],
                        ['name' => 'Check',       'value' => $checkName],
                        ['name' => 'Environment', 'value' => $env],
                        ['name' => 'Error',       'value' => $error],
                        ['name' => 'Time',        'value' => now()->toDateTimeString()],
                    ],
                    'markdown' => true,
                ],
            ],
            'potentialAction' => [
                [
                    '@type'   => 'OpenUri',
                    'name'    => 'View Dashboard',
                    'targets' => [['os' => 'default', 'uri' => url('/dashboard')]],
                ],
            ],
        ];
    }
}
