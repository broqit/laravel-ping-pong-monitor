<?php

namespace App\Notifications;

use App\Models\ServiceCheck;
use App\Services\Monitor\CheckResultDTO;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Messages\SlackMessage;
use Illuminate\Notifications\Notification;

class ServiceRecoveredNotification extends Notification implements ShouldQueue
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
        $activeIncident = $this->check->incidents()->latest('started_at')->first();
        $downFor = $activeIncident ? $activeIncident->durationForHumans() : 'unknown duration';

        return (new MailMessage)
            ->success()
            ->subject("✅ [{$env}] {$service} / {$checkName} recovered")
            ->greeting("Service Recovered")
            ->line("**{$service} / {$checkName}** on **{$env}** is back online.")
            ->line("**Down for:** {$downFor}")
            ->when($this->result->responseTimeMs !== null, fn ($m) => $m->line("**Response time:** {$this->result->responseTimeMs}ms"))
            ->line("**Recovered at:** " . now()->toDateTimeString())
            ->action('View Dashboard', url('/dashboard'));
    }

    public function toSlack($notifiable): SlackMessage
    {
        $env = $this->check->environment->name;
        $service = $this->check->service->name;
        $checkName = $this->check->name;

        return (new SlackMessage)
            ->success()
            ->content("✅ *[{$env}] {$service} / {$checkName}* recovered")
            ->attachment(function ($attachment) {
                $attachment
                    ->title('Recovery Details')
                    ->fields([
                        'Service' => $this->check->service->name,
                        'Check' => $this->check->name,
                        'Environment' => $this->check->environment->name,
                        'Response time' => ($this->result->responseTimeMs ?? '?') . 'ms',
                        'Time' => now()->toDateTimeString(),
                    ]);
            });
    }

    public function toWebhookPayload(string $type): array
    {
        $env = $this->check->environment->name;
        $service = $this->check->service->name;
        $checkName = $this->check->name;

        if ($type === 'discord') {
            return [
                'embeds' => [[
                    'title' => "✅ Recovered: {$service} / {$checkName}",
                    'description' => "**Environment:** {$env}\n**Response time:** {$this->result->responseTimeMs}ms",
                    'color' => 3066993, // green
                    'timestamp' => now()->toIso8601String(),
                ]],
            ];
        }

        return [
            'event' => 'service_recovered',
            'service' => $service,
            'check' => $checkName,
            'environment' => $env,
            'response_time_ms' => $this->result->responseTimeMs,
            'timestamp' => now()->toIso8601String(),
        ];
    }

    public function toTelegramText(): string
    {
        $env = $this->check->environment->name;
        $service = $this->check->service->name;
        $checkName = $this->check->name;

        return "✅ <b>Service RECOVERED</b>\n\n"
            . "<b>Service:</b> {$service}\n"
            . "<b>Check:</b> {$checkName}\n"
            . "<b>Environment:</b> {$env}\n"
            . "<b>Response time:</b> " . ($this->result->responseTimeMs ?? '?') . "ms\n"
            . "<b>Time:</b> " . now()->toDateTimeString();
    }

    public function toTeamsPayload(): array
    {
        $env = $this->check->environment->name;
        $service = $this->check->service->name;
        $checkName = $this->check->name;
        $activeIncident = $this->check->incidents()->latest('started_at')->first();
        $downFor = $activeIncident ? $activeIncident->durationForHumans() : 'unknown';

        return [
            '@type'      => 'MessageCard',
            '@context'   => 'https://schema.org/extensions',
            'themeColor' => '00B050',
            'summary'    => "Recovered: {$service} / {$checkName}",
            'sections'   => [
                [
                    'activityTitle'    => "✅ Recovered: **{$service} / {$checkName}**",
                    'activitySubtitle' => "Environment: **{$env}**",
                    'facts'            => [
                        ['name' => 'Service',       'value' => $service],
                        ['name' => 'Check',         'value' => $checkName],
                        ['name' => 'Environment',   'value' => $env],
                        ['name' => 'Down for',      'value' => $downFor],
                        ['name' => 'Response time', 'value' => ($this->result->responseTimeMs ?? '?') . 'ms'],
                        ['name' => 'Recovered at',  'value' => now()->toDateTimeString()],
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
