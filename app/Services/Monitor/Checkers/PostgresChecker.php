<?php

namespace App\Services\Monitor\Checkers;

use App\Models\ServiceCheck;
use App\Services\Monitor\CheckResultDTO;
use PDO;
use PDOException;

class PostgresChecker
{
    public function check(ServiceCheck $check): CheckResultDTO
    {
        $config   = $check->config ?? [];
        $port     = $check->port ?? 5432;
        $database = $config['database'] ?? 'postgres';
        $username = $config['username'] ?? 'postgres';
        $password = $config['password'] ?? '';
        $timeout  = (int) ($config['timeout'] ?? 5);
        $sslmode  = $config['sslmode'] ?? 'prefer'; // disable | allow | prefer | require | verify-ca | verify-full

        $start = microtime(true);

        try {
            $dsn = "pgsql:host={$check->host};port={$port};dbname={$database};connect_timeout={$timeout};sslmode={$sslmode}";

            $pdo = new PDO($dsn, $username, $password, [
                PDO::ATTR_ERRMODE    => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT    => $timeout,
            ]);

            $stmt = $pdo->query('SELECT version(), pg_postmaster_start_time()');
            $row  = $stmt->fetch(PDO::FETCH_NUM);
            $responseTimeMs = (int) ((microtime(true) - $start) * 1000);

            // Extract short version string, e.g. "PostgreSQL 15.4"
            preg_match('/PostgreSQL [\d.]+/', $row[0] ?? '', $m);
            $version = $m[0] ?? 'PostgreSQL';

            return CheckResultDTO::up($responseTimeMs, "{$version} — SELECT OK");

        } catch (PDOException $e) {
            $responseTimeMs = (int) ((microtime(true) - $start) * 1000);

            return CheckResultDTO::down("PostgreSQL error: {$e->getMessage()}", $responseTimeMs);
        }
    }
}
