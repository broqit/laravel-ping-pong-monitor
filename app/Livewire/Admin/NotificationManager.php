<?php

namespace App\Livewire\Admin;

use App\Models\NotificationChannel;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Validate;
use Livewire\Component;

class NotificationManager extends Component
{
    public bool $showForm = false;
    public ?int $editingId = null;

    #[Validate('required|in:email,slack,telegram,discord,teams,webhook')]
    public string $type = 'email';

    #[Validate('required|string|max:100')]
    public string $name = '';

    public array $config = [];

    #[Validate('boolean')]
    public bool $isEnabled = true;

    #[Validate('boolean')]
    public bool $notifyOnDown = true;

    #[Validate('boolean')]
    public bool $notifyOnRecovery = true;

    public array $testResults = [];

    #[Computed]
    public function channels(): \Illuminate\Database\Eloquent\Collection
    {
        return NotificationChannel::orderBy('type')->orderBy('name')->get();
    }

    public function openForm(?int $id = null): void
    {
        $this->resetForm();
        $this->editingId = $id;
        $this->showForm = true;

        if ($id) {
            $channel = NotificationChannel::findOrFail($id);
            $this->type = $channel->type;
            $this->name = $channel->name;
            $this->config = $channel->config;
            $this->isEnabled = $channel->is_enabled;
            $this->notifyOnDown = $channel->notify_on_down;
            $this->notifyOnRecovery = $channel->notify_on_recovery;
        }
    }

    public function save(): void
    {
        $this->validate([
            'type' => 'required|in:email,slack,telegram,discord,teams,webhook',
            'name' => 'required|string|max:100',
        ]);

        $data = [
            'type' => $this->type,
            'name' => $this->name,
            'config' => $this->config,
            'is_enabled' => $this->isEnabled,
            'notify_on_down' => $this->notifyOnDown,
            'notify_on_recovery' => $this->notifyOnRecovery,
        ];

        if ($this->editingId) {
            NotificationChannel::findOrFail($this->editingId)->update($data);
        } else {
            NotificationChannel::create($data);
        }

        $this->resetForm();
        unset($this->channels);
    }

    public function delete(int $id): void
    {
        NotificationChannel::findOrFail($id)->delete();
        unset($this->channels);
    }

    public function toggle(int $id): void
    {
        $channel = NotificationChannel::findOrFail($id);
        $channel->update(['is_enabled' => ! $channel->is_enabled]);
        unset($this->channels);
    }

    public function sendTest(int $id): void
    {
        $channel = NotificationChannel::findOrFail($id);

        try {
            $message = $this->sendTestToChannel($channel);
            $this->testResults[$id] = [
                'status' => 'ok',
                'message' => $message,
                'at' => now()->format('H:i:s'),
            ];
        } catch (\Throwable $e) {
            logger()->error("Failed to send test notification to {$channel->name}: {$e->getMessage()}");
            $this->testResults[$id] = [
                'status' => 'error',
                'message' => $e->getMessage(),
                'at' => now()->format('H:i:s'),
            ];
        }
    }

    private function resetForm(): void
    {
        $this->showForm = false;
        $this->editingId = null;
        $this->type = 'email';
        $this->name = '';
        $this->config = [];
        $this->isEnabled = true;
        $this->notifyOnDown = true;
        $this->notifyOnRecovery = true;
    }

    private function sendTestToChannel(NotificationChannel $channel): string
    {
        $subject = '[Ping-Pong] Test notification';
        $text = "Test notification sent at " . now()->toDateTimeString() . " for channel '{$channel->name}' ({$channel->type}).";

        return match ($channel->type) {
            'email' => $this->sendTestEmail($channel, $subject, $text),
            'slack' => $this->sendTestSlack($channel, $text),
            'discord', 'webhook' => $this->sendTestWebhook($channel, $text),
            'telegram' => $this->sendTestTelegram($channel, $text),
            'teams' => $this->sendTestTeams($channel, $text),
            default => throw new \RuntimeException("Unsupported channel type: {$channel->type}"),
        };
    }

    private function sendTestEmail(NotificationChannel $channel, string $subject, string $text): string
    {
        $to = $channel->config['to'] ?? null;
        if (! is_string($to) || $to === '') {
            throw new \RuntimeException('Email recipient (config.to) is missing.');
        }

        Mail::raw($text, function ($message) use ($to, $subject): void {
            $message->to($to)->subject($subject);
        });

        return "Email sent to {$to}";
    }

    private function sendTestSlack(NotificationChannel $channel, string $text): string
    {
        $webhookUrl = $channel->config['webhook_url'] ?? null;
        if (! is_string($webhookUrl) || $webhookUrl === '') {
            throw new \RuntimeException('Slack webhook URL (config.webhook_url) is missing.');
        }

        $response = Http::post($webhookUrl, [
            'text' => "🧪 {$text}",
        ]);

        if (! $response->successful()) {
            throw new \RuntimeException("Slack returned HTTP {$response->status()}.");
        }

        return 'Slack test message sent';
    }

    private function sendTestWebhook(NotificationChannel $channel, string $text): string
    {
        $webhookUrl = $channel->config['webhook_url'] ?? null;
        if (! is_string($webhookUrl) || $webhookUrl === '') {
            throw new \RuntimeException('Webhook URL (config.webhook_url) is missing.');
        }

        $payload = $channel->type === 'discord'
            ? ['content' => "🧪 {$text}"]
            : [
                'event' => 'test_notification',
                'message' => $text,
                'timestamp' => now()->toIso8601String(),
            ];

        $response = Http::post($webhookUrl, $payload);

        if (! $response->successful()) {
            throw new \RuntimeException(ucfirst($channel->type) . " returned HTTP {$response->status()}.");
        }

        return ucfirst($channel->type) . ' test message sent';
    }

    private function sendTestTelegram(NotificationChannel $channel, string $text): string
    {
        $token = $channel->config['bot_token'] ?? null;
        $chatId = $channel->config['chat_id'] ?? null;
        if (! is_string($token) || $token === '' || ! is_string($chatId) || $chatId === '') {
            throw new \RuntimeException('Telegram bot_token or chat_id is missing.');
        }

        $response = Http::post(
            "https://api.telegram.org/bot{$token}/sendMessage",
            [
                'chat_id' => $chatId,
                'text' => "🧪 {$text}",
            ]
        );

        if (! $response->successful()) {
            throw new \RuntimeException("Telegram returned HTTP {$response->status()}.");
        }

        return "Telegram test message sent to {$chatId}";
    }

    private function sendTestTeams(NotificationChannel $channel, string $text): string
    {
        $webhookUrl = $channel->config['webhook_url'] ?? null;
        if (! is_string($webhookUrl) || $webhookUrl === '') {
            throw new \RuntimeException('Teams webhook URL (config.webhook_url) is missing.');
        }

        $response = Http::post($webhookUrl, [
            '@type' => 'MessageCard',
            '@context' => 'https://schema.org/extensions',
            'themeColor' => '2F6FEB',
            'summary' => 'Ping-Pong test notification',
            'sections' => [[
                'activityTitle' => 'Ping-Pong test notification',
                'activitySubtitle' => now()->toDateTimeString(),
                'text' => $text,
            ]],
        ]);

        if (! $response->successful()) {
            throw new \RuntimeException("Teams returned HTTP {$response->status()}.");
        }

        return 'Teams test message sent';
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.admin.notification-manager');
    }
}
