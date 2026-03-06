<?php

namespace App\Services\Monitor\Checkers;

use App\Models\ServiceCheck;
use App\Services\Monitor\CheckResultDTO;
use Illuminate\Support\Facades\Http;

class MinioChecker
{
    public function check(ServiceCheck $check): CheckResultDTO
    {
        $config = $check->config ?? [];
        $port = $check->port ?? 9000;
        $timeout = (int) ($config['timeout'] ?? 5);
        $verifySsl = (bool) ($config['verify_ssl'] ?? false);

        $scheme = in_array($port, [443, 9443]) || ($config['scheme'] ?? 'http') === 'https'
            ? 'https'
            : 'http';

        // MinIO liveness probe — returns 200 when node is reachable
        $liveUrl = "{$scheme}://{$check->host}:{$port}/minio/health/live";

        $start = microtime(true);

        try {
            $request = Http::timeout($timeout);
            if (! $verifySsl) {
                $request = $request->withoutVerifying();
            }

            $liveResponse = $request->get($liveUrl);
            $responseTimeMs = (int) ((microtime(true) - $start) * 1000);

            if ($liveResponse->status() !== 200) {
                return CheckResultDTO::down(
                    "MinIO liveness probe HTTP {$liveResponse->status()}",
                    $responseTimeMs
                );
            }

            // Optionally check readiness (cluster-aware)
            if ($config['check_ready'] ?? false) {
                $readyUrl = "{$scheme}://{$check->host}:{$port}/minio/health/ready";
                $readyResponse = $request->get($readyUrl);

                if ($readyResponse->status() !== 200) {
                    return CheckResultDTO::degraded(
                        "MinIO node live but readiness probe HTTP {$readyResponse->status()}",
                        $responseTimeMs
                    );
                }
            }

            return CheckResultDTO::up($responseTimeMs, "MinIO OK ({$liveResponse->status()})");

        } catch (\Throwable $e) {
            $responseTimeMs = (int) ((microtime(true) - $start) * 1000);

            return CheckResultDTO::down("MinIO error: {$e->getMessage()}", $responseTimeMs);
        }
    }
}
