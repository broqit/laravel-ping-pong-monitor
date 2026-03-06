<?php

namespace App\Services\Monitor\Checkers;

use App\Models\ServiceCheck;
use App\Services\Monitor\CheckResultDTO;
use PDO;
use PDOException;

class SphinxChecker
{
    // 9312 — binary protocol (legacy), 9306 — SphinxQL (MySQL-compatible)
    private const PORT_SPHINXQL = 9306;

    public function check(ServiceCheck $check): CheckResultDTO
    {
        $config = $check->config ?? [];
        $port = $check->port ?? 9312;
        $timeout = (int) ($config['timeout'] ?? 5);

        // Port 9306 = SphinxQL — we can use MySQL protocol to run SHOW STATUS
        if ((int) $port === self::PORT_SPHINXQL) {
            return $this->checkSphinxQL($check, $port, $timeout);
        }

        // Default: TCP connection to binary port (9312 or custom)
        return $this->checkTcp($check, $port, $timeout);
    }

    private function checkSphinxQL(ServiceCheck $check, int $port, int $timeout): CheckResultDTO
    {
        $start = microtime(true);

        try {
            $dsn = "mysql:host={$check->host};port={$port};charset=utf8";
            $pdo = new PDO($dsn, '', '', [
                PDO::ATTR_TIMEOUT => $timeout,
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);

            $stmt = $pdo->query('SHOW STATUS');
            $rows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
            $responseTimeMs = (int) ((microtime(true) - $start) * 1000);

            $uptime = $rows['uptime'] ?? null;
            $msg = $uptime !== null
                ? "SphinxQL OK, uptime: {$uptime}s"
                : 'SphinxQL SHOW STATUS OK';

            return CheckResultDTO::up($responseTimeMs, $msg);

        } catch (PDOException $e) {
            $responseTimeMs = (int) ((microtime(true) - $start) * 1000);

            return CheckResultDTO::down("SphinxQL error: {$e->getMessage()}", $responseTimeMs);
        }
    }

    private function checkTcp(ServiceCheck $check, int $port, int $timeout): CheckResultDTO
    {
        $start = microtime(true);

        $socket = @fsockopen($check->host, $port, $errno, $errstr, $timeout);
        $responseTimeMs = (int) ((microtime(true) - $start) * 1000);

        if ($socket === false) {
            return CheckResultDTO::down(
                "Sphinx TCP {$check->host}:{$port} — {$errstr} ({$errno})",
                $responseTimeMs
            );
        }

        fclose($socket);

        return CheckResultDTO::up($responseTimeMs, "Sphinx TCP {$check->host}:{$port} connected");
    }
}
