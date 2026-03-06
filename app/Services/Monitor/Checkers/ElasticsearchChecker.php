<?php

namespace App\Services\Monitor\Checkers;

use App\Models\ServiceCheck;
use App\Services\Monitor\CheckResultDTO;
use Illuminate\Support\Facades\Http;

class ElasticsearchChecker
{
    public function check(ServiceCheck $check): CheckResultDTO
    {
        $config = $check->config ?? [];
        $port = $check->port ?? 9200;
        $username = $config['username'] ?? null;
        $password = $config['password'] ?? null;
        $timeout = (int) ($config['timeout'] ?? 10);
        $verifySsl = (bool) ($config['verify_ssl'] ?? true);

        $scheme = ($port === 443 || ($config['scheme'] ?? 'http') === 'https') ? 'https' : 'http';
        $url = "{$scheme}://{$check->host}:{$port}/_cluster/health";

        $start = microtime(true);

        try {
            $request = Http::timeout($timeout)->withoutVerifying(! $verifySsl);

            if ($username) {
                $request = $request->withBasicAuth($username, $password ?? '');
            }

            $response = $request->get($url);
            $responseTimeMs = (int) ((microtime(true) - $start) * 1000);

            if (! $response->successful()) {
                return CheckResultDTO::down(
                    "Elasticsearch HTTP {$response->status()}",
                    $responseTimeMs
                );
            }

            $data = $response->json();
            $clusterStatus = $data['status'] ?? 'unknown';

            if ($clusterStatus === 'red') {
                return CheckResultDTO::down(
                    "Cluster health: RED - {$data['cluster_name']}",
                    $responseTimeMs
                );
            }

            if ($clusterStatus === 'yellow') {
                return CheckResultDTO::degraded(
                    "Cluster health: YELLOW - {$data['cluster_name']}",
                    $responseTimeMs
                );
            }

            return CheckResultDTO::up($responseTimeMs, "Cluster health: GREEN - {$data['cluster_name']}");

        } catch (\Throwable $e) {
            $responseTimeMs = (int) ((microtime(true) - $start) * 1000);

            return CheckResultDTO::down("Elasticsearch error: {$e->getMessage()}", $responseTimeMs);
        }
    }
}
