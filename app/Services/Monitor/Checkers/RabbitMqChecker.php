<?php

namespace App\Services\Monitor\Checkers;

use App\Models\ServiceCheck;
use App\Services\Monitor\CheckResultDTO;
use Illuminate\Support\Facades\Http;

class RabbitMqChecker
{
    private const PORT_MANAGEMENT = 15672;
    private const PORT_AMQP       = 5672;
    private const PORT_AMQPS      = 5671;

    public function check(ServiceCheck $check): CheckResultDTO
    {
        $config = $check->config ?? [];
        $port   = $check->port ?? self::PORT_MANAGEMENT;

        return match ((int) $port) {
            self::PORT_AMQP, self::PORT_AMQPS => $this->checkTcp($check, $port, $config),
            default                            => $this->checkManagementApi($check, $port, $config),
        };
    }

    private function checkManagementApi(ServiceCheck $check, int $port, array $config): CheckResultDTO
    {
        $username  = $config['username'] ?? 'guest';
        $password  = $config['password'] ?? 'guest';
        $vhost     = rawurlencode($config['vhost'] ?? '/');
        $timeout   = (int) ($config['timeout'] ?? 5);
        $verifySsl = (bool) ($config['verify_ssl'] ?? false);
        $scheme    = $port === 15671 || ($config['scheme'] ?? 'http') === 'https' ? 'https' : 'http';

        // Aliveness check — creates a test queue, publishes and consumes one message
        $url = "{$scheme}://{$check->host}:{$port}/api/health/checks/aliveness";

        $start = microtime(true);

        try {
            $request = Http::timeout($timeout)->withBasicAuth($username, $password);

            if (! $verifySsl) {
                $request = $request->withoutVerifying();
            }

            $response = $request->get($url);
            $responseTimeMs = (int) ((microtime(true) - $start) * 1000);

            if ($response->status() === 401) {
                return CheckResultDTO::down('RabbitMQ: invalid credentials (401)', $responseTimeMs);
            }

            if (! $response->successful()) {
                return CheckResultDTO::down("RabbitMQ management API HTTP {$response->status()}", $responseTimeMs);
            }

            $status = $response->json('status');

            if ($status !== 'ok') {
                return CheckResultDTO::degraded(
                    "RabbitMQ aliveness: {$status} — " . ($response->json('reason') ?? ''),
                    $responseTimeMs
                );
            }

            // Optionally fetch overview for extra context
            if ($config['check_overview'] ?? false) {
                $overview = $request->get("{$scheme}://{$check->host}:{$port}/api/overview");
                if ($overview->successful()) {
                    $queued = $overview->json('queue_totals.messages') ?? 0;

                    return CheckResultDTO::up($responseTimeMs, "RabbitMQ OK, queued messages: {$queued}");
                }
            }

            return CheckResultDTO::up($responseTimeMs, 'RabbitMQ aliveness: ok');

        } catch (\Throwable $e) {
            $responseTimeMs = (int) ((microtime(true) - $start) * 1000);

            return CheckResultDTO::down("RabbitMQ error: {$e->getMessage()}", $responseTimeMs);
        }
    }

    private function checkTcp(ServiceCheck $check, int $port, array $config): CheckResultDTO
    {
        $timeout = (int) ($config['timeout'] ?? 5);
        $start   = microtime(true);

        $socket = @fsockopen($check->host, $port, $errno, $errstr, $timeout);
        $responseTimeMs = (int) ((microtime(true) - $start) * 1000);

        if ($socket === false) {
            return CheckResultDTO::down(
                "RabbitMQ AMQP {$check->host}:{$port} — {$errstr} ({$errno})",
                $responseTimeMs
            );
        }

        fclose($socket);

        return CheckResultDTO::up($responseTimeMs, "RabbitMQ AMQP {$check->host}:{$port} connected");
    }
}
