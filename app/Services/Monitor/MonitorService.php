<?php

namespace App\Services\Monitor;

use App\Models\CheckResult;
use App\Models\Incident;
use App\Models\NotificationChannel;
use App\Models\ServiceCheck;
use App\Notifications\ServiceDownNotification;
use App\Notifications\ServiceRecoveredNotification;
use Illuminate\Support\Facades\Notification;

class MonitorService
{
    private const MAX_RESULTS_PER_CHECK = 500;

    public function runCheck(ServiceCheck $check): CheckResultDTO
    {
        $checker = CheckerFactory::make($check->type);
        $result = $checker->check($check);

        $this->persistResult($check, $result);
        $this->updateCheckStatus($check, $result);
        $this->handleIncidents($check, $result);

        return $result;
    }

    private function persistResult(ServiceCheck $check, CheckResultDTO $result): void
    {
        CheckResult::create([
            'service_check_id' => $check->id,
            'status' => $result->status,
            'response_time_ms' => $result->responseTimeMs,
            'message' => $result->message,
            'checked_at' => now(),
        ]);

        // Prune old results to keep the table lean
        $count = $check->results()->count();
        if ($count > self::MAX_RESULTS_PER_CHECK) {
            $keepIds = $check->results()
                ->orderByDesc('checked_at')
                ->limit(self::MAX_RESULTS_PER_CHECK)
                ->pluck('id');

            CheckResult::where('service_check_id', $check->id)
                ->whereNotIn('id', $keepIds)
                ->delete();
        }
    }

    private function updateCheckStatus(ServiceCheck $check, CheckResultDTO $result): void
    {
        $previousStatus = $check->status;

        $check->update([
            'status' => $result->status,
            'last_checked_at' => now(),
            'last_response_time_ms' => $result->responseTimeMs,
            'consecutive_failures' => $result->isUp()
                ? 0
                : $check->consecutive_failures + 1,
        ]);

        $check->refresh();
        $check->setAttribute('_previous_status', $previousStatus);
    }

    private function handleIncidents(ServiceCheck $check, CheckResultDTO $result): void
    {
        $previousStatus = $check->getAttribute('_previous_status') ?? 'unknown';
        $wasUp = in_array($previousStatus, ['up', 'unknown']);
        $isNowDown = in_array($result->status, ['down', 'degraded']);

        if ($wasUp && $isNowDown) {
            // Service went down
            Incident::create([
                'service_check_id' => $check->id,
                'started_at' => now(),
            ]);

            $this->sendNotifications('down', $check, $result);
        } elseif (! $wasUp && $result->isUp()) {
            // Service recovered
            $activeIncident = $check->activeIncident;
            if ($activeIncident) {
                $activeIncident->update(['resolved_at' => now()]);
            }

            $this->sendNotifications('recovery', $check, $result);
        }
    }

    private function sendNotifications(string $event, ServiceCheck $check, CheckResultDTO $result): void
    {
        $channels = NotificationChannel::where('is_enabled', true)->get();

        foreach ($channels as $channel) {
            if ($event === 'down' && ! $channel->notify_on_down) {
                continue;
            }
            if ($event === 'recovery' && ! $channel->notify_on_recovery) {
                continue;
            }

            $notification = $event === 'down'
                ? new ServiceDownNotification($check, $result)
                : new ServiceRecoveredNotification($check, $result);

            try {
                $this->sendToChannel($channel, $notification);
            } catch (\Throwable $e) {
                logger()->error("Failed to send notification to {$channel->name}: {$e->getMessage()}");
            }
        }
    }

    private function sendToChannel(NotificationChannel $channel, $notification): void
    {
        match ($channel->type) {
            'email' => Notification::route('mail', $channel->config['to'])
                ->notify($notification),
            'slack' => Notification::route('slack', $channel->config['webhook_url'])
                ->notify($notification),
            'discord', 'webhook' => $this->sendWebhook(
                $channel->config['webhook_url'],
                $notification->toWebhookPayload($channel->type)
            ),
            'telegram' => $this->sendTelegram($channel, $notification),
            'teams'    => $this->sendWebhook(
                $channel->config['webhook_url'],
                $notification->toTeamsPayload()
            ),
            default => null,
        };
    }

    private function sendWebhook(string $url, array $payload): void
    {
        \Illuminate\Support\Facades\Http::post($url, $payload);
    }

    private function sendTelegram(NotificationChannel $channel, $notification): void
    {
        $token = $channel->config['bot_token'] ?? '';
        $chatId = $channel->config['chat_id'] ?? '';

        if (! $token || ! $chatId) {
            return;
        }

        $text = $notification->toTelegramText();

        \Illuminate\Support\Facades\Http::post(
            "https://api.telegram.org/bot{$token}/sendMessage",
            ['chat_id' => $chatId, 'text' => $text, 'parse_mode' => 'HTML']
        );
    }
}
