<?php

namespace App\Services\Monitor\Checkers;

use App\Models\ServiceCheck;
use App\Services\Monitor\CheckResultDTO;

class MemcacheChecker
{
    public function check(ServiceCheck $check): CheckResultDTO
    {
        $config = $check->config ?? [];
        $port = $check->port ?? 11211;
        $timeout = (int) ($config['timeout'] ?? 5);

        $start = microtime(true);

        try {
            if (extension_loaded('memcached')) {
                $memcached = new \Memcached;
                $memcached->setOption(\Memcached::OPT_CONNECT_TIMEOUT, $timeout * 1000);
                $memcached->addServer($check->host, $port);

                $stats = $memcached->getStats();
                $responseTimeMs = (int) ((microtime(true) - $start) * 1000);

                $key = "{$check->host}:{$port}";
                if (! empty($stats[$key]) && isset($stats[$key]['uptime'])) {
                    return CheckResultDTO::up($responseTimeMs, "Memcache uptime: {$stats[$key]['uptime']}s");
                }

                return CheckResultDTO::down("Memcache stats failed", $responseTimeMs);
            }

            // Fallback TCP check
            $socket = @fsockopen($check->host, $port, $errno, $errstr, $timeout);
            $responseTimeMs = (int) ((microtime(true) - $start) * 1000);

            if (! $socket) {
                return CheckResultDTO::down("Memcache TCP {$check->host}:{$port} - {$errstr}", $responseTimeMs);
            }

            // Send stats command
            fwrite($socket, "stats\r\n");
            $response = fread($socket, 128);
            fclose($socket);

            if (str_contains($response, 'STAT')) {
                return CheckResultDTO::up($responseTimeMs, 'Memcache STAT OK');
            }

            return CheckResultDTO::down('Memcache invalid response', $responseTimeMs);

        } catch (\Throwable $e) {
            $responseTimeMs = (int) ((microtime(true) - $start) * 1000);

            return CheckResultDTO::down("Memcache error: {$e->getMessage()}", $responseTimeMs);
        }
    }
}
