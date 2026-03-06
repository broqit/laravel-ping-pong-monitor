<?php

namespace App\Services\Monitor\Checkers;

use App\Models\ServiceCheck;
use App\Services\Monitor\CheckResultDTO;

class RedisChecker
{
    public function check(ServiceCheck $check): CheckResultDTO
    {
        $config = $check->config ?? [];
        $port = $check->port ?? 6379;
        $password = $config['password'] ?? null;
        $database = (int) ($config['database'] ?? 0);
        $timeout = (float) ($config['timeout'] ?? 5.0);

        $start = microtime(true);

        try {
            if (extension_loaded('redis')) {
                $redis = new \Redis;
                $redis->connect($check->host, $port, $timeout);

                if ($password) {
                    $redis->auth($password);
                }

                if ($database > 0) {
                    $redis->select($database);
                }

                $pong = $redis->ping();
                $responseTimeMs = (int) ((microtime(true) - $start) * 1000);

                if ($pong === true || $pong === '+PONG' || $pong === 'PONG') {
                    return CheckResultDTO::up($responseTimeMs, 'Redis PONG');
                }

                return CheckResultDTO::down("Redis PING failed: {$pong}", $responseTimeMs);
            }

            // Fallback to TCP check if no Redis extension
            $socket = @fsockopen($check->host, $port, $errno, $errstr, (int) $timeout);
            $responseTimeMs = (int) ((microtime(true) - $start) * 1000);

            if (! $socket) {
                return CheckResultDTO::down("Redis TCP {$check->host}:{$port} - {$errstr}", $responseTimeMs);
            }

            fclose($socket);

            return CheckResultDTO::up($responseTimeMs, "Redis TCP connected (no ext)");

        } catch (\Throwable $e) {
            $responseTimeMs = (int) ((microtime(true) - $start) * 1000);

            return CheckResultDTO::down("Redis error: {$e->getMessage()}", $responseTimeMs);
        }
    }
}
