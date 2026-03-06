<?php

namespace App\Services\Monitor\Checkers;

use App\Models\ServiceCheck;
use App\Services\Monitor\CheckResultDTO;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class HttpChecker
{
    public function check(ServiceCheck $check): CheckResultDTO
    {
        $config = $check->config ?? [];
        $url = $config['url'] ?? "http://{$check->host}";
        $method = strtolower($config['method'] ?? 'get');
        $expectedStatus = (int) ($config['expected_status'] ?? 200);
        $timeout = (int) ($config['timeout'] ?? 10);
        $expectedBody = $config['expected_body'] ?? null;
        $verifySsl = (bool) ($config['verify_ssl'] ?? true);
        $degradedThresholdMs = (int) ($config['degraded_threshold_ms'] ?? 5000);

        $start = microtime(true);

        try {
            $request = Http::timeout($timeout);

            if (! $verifySsl) {
                $request = $request->withoutVerifying();
            }

            if (! empty($config['auth']['username'])) {
                $request = $request->withBasicAuth(
                    $config['auth']['username'],
                    $config['auth']['password'] ?? ''
                );
            }

            if (! empty($config['headers'])) {
                $request = $request->withHeaders($config['headers']);
            }

            $response = $request->{$method}($url);
            $responseTimeMs = (int) ((microtime(true) - $start) * 1000);

            if ($response->status() !== $expectedStatus) {
                return CheckResultDTO::down(
                    "HTTP {$response->status()} (expected {$expectedStatus})",
                    $responseTimeMs
                );
            }

            if ($expectedBody && ! str_contains($response->body(), $expectedBody)) {
                return CheckResultDTO::degraded(
                    "Response body does not contain expected string",
                    $responseTimeMs
                );
            }

            if ($responseTimeMs > $degradedThresholdMs) {
                return CheckResultDTO::degraded(
                    "Slow response: {$responseTimeMs}ms",
                    $responseTimeMs
                );
            }

            return CheckResultDTO::up($responseTimeMs, "HTTP {$response->status()}");

        } catch (ConnectionException $e) {
            $responseTimeMs = (int) ((microtime(true) - $start) * 1000);

            return CheckResultDTO::down("Connection failed: {$e->getMessage()}", $responseTimeMs);
        } catch (\Throwable $e) {
            $responseTimeMs = (int) ((microtime(true) - $start) * 1000);

            return CheckResultDTO::down($e->getMessage(), $responseTimeMs);
        }
    }
}
