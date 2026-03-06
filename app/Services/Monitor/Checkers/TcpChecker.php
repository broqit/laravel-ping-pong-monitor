<?php

namespace App\Services\Monitor\Checkers;

use App\Models\ServiceCheck;
use App\Services\Monitor\CheckResultDTO;

class TcpChecker
{
    public function check(ServiceCheck $check): CheckResultDTO
    {
        $config = $check->config ?? [];
        $timeout = (int) ($config['timeout'] ?? 5);
        $port = $check->port ?? 80;

        $start = microtime(true);

        $socket = @fsockopen($check->host, $port, $errno, $errstr, $timeout);
        $responseTimeMs = (int) ((microtime(true) - $start) * 1000);

        if ($socket === false) {
            return CheckResultDTO::down("TCP {$check->host}:{$port} - {$errstr} ({$errno})", $responseTimeMs);
        }

        fclose($socket);

        return CheckResultDTO::up($responseTimeMs, "TCP {$check->host}:{$port} connected");
    }
}
