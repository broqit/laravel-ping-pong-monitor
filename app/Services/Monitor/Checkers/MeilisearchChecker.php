<?php

namespace App\Services\Monitor\Checkers;

use App\Models\ServiceCheck;
use App\Services\Monitor\CheckResultDTO;
use Illuminate\Support\Facades\Http;

class MeilisearchChecker
{
    public function check(ServiceCheck $check): CheckResultDTO
    {
        $config = $check->config ?? [];
        $port = $check->port ?? 7700;
        $timeout = (int) ($config['timeout'] ?? 5);
        $apiKey = $config['api_key'] ?? null;
        $verifySsl = (bool) ($config['verify_ssl'] ?? false);

        $scheme = in_array($port, [443]) || ($config['scheme'] ?? 'http') === 'https'
            ? 'https'
            : 'http';

        $url = "{$scheme}://{$check->host}:{$port}/health";

        $start = microtime(true);

        try {
            $request = Http::timeout($timeout);

            if (! $verifySsl) {
                $request = $request->withoutVerifying();
            }

            if ($apiKey) {
                $request = $request->withHeaders(['Authorization' => "Bearer {$apiKey}"]);
            }

            $response = $request->get($url);
            $responseTimeMs = (int) ((microtime(true) - $start) * 1000);

            if (! $response->successful()) {
                return CheckResultDTO::down(
                    "Meilisearch HTTP {$response->status()}",
                    $responseTimeMs
                );
            }

            $status = $response->json('status');

            if ($status !== 'available') {
                return CheckResultDTO::degraded(
                    "Meilisearch status: {$status}",
                    $responseTimeMs
                );
            }

            return CheckResultDTO::up($responseTimeMs, "Meilisearch status: available");

        } catch (\Throwable $e) {
            $responseTimeMs = (int) ((microtime(true) - $start) * 1000);

            return CheckResultDTO::down("Meilisearch error: {$e->getMessage()}", $responseTimeMs);
        }
    }
}
