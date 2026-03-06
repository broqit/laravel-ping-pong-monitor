<?php

namespace App\Services\Monitor\Checkers;

use App\Models\ServiceCheck;
use App\Services\Monitor\CheckResultDTO;
use PDO;
use PDOException;

class MysqlChecker
{
    public function check(ServiceCheck $check): CheckResultDTO
    {
        $config = $check->config ?? [];
        $port = $check->port ?? 3306;
        $database = $config['database'] ?? 'information_schema';
        $username = $config['username'] ?? 'root';
        $password = $config['password'] ?? '';
        $timeout = (int) ($config['timeout'] ?? 5);

        $start = microtime(true);

        try {
            $dsn = "mysql:host={$check->host};port={$port};dbname={$database};charset=utf8";
            $pdo = new PDO($dsn, $username, $password, [
                PDO::ATTR_TIMEOUT => $timeout,
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);

            $pdo->query('SELECT 1');
            $responseTimeMs = (int) ((microtime(true) - $start) * 1000);

            return CheckResultDTO::up($responseTimeMs, 'MySQL SELECT 1 OK');
        } catch (PDOException $e) {
            $responseTimeMs = (int) ((microtime(true) - $start) * 1000);

            return CheckResultDTO::down("MySQL error: {$e->getMessage()}", $responseTimeMs);
        }
    }
}
