<?php

namespace App\Services\Monitor\Checkers;

use App\Models\ServiceCheck;
use App\Services\Monitor\CheckResultDTO;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Checks REMP-style /health endpoints that return:
 *   {"status":"OK","database":{"status":"OK"},"redis":{"status":"OK"},"log":{"status":"OK"},...}
 *
 * Config options:
 *   url        — full URL, e.g. http://beam.internal:8080/health  (required)
 *   component  — which key to inspect: "overall" | "database" | "redis" | "log" | "storage"
 *                default: "overall" (checks top-level "status")
 *   ok_value   — string that means healthy, default "OK"
 *   timeout    — seconds, default 8
 *   verify_ssl — bool, default true
 */
class RempHealthChecker
{
    public function check(ServiceCheck $check): CheckResultDTO
    {
        $config    = $check->config ?? [];
        $url       = $config['url'] ?? "http://{$check->host}:{$check->port}/health";
        $component = $config['component'] ?? 'overall';
        $okValue   = $config['ok_value'] ?? 'OK';
        $timeout   = (int) ($config['timeout'] ?? 8);
        $verifySsl = (bool) ($config['verify_ssl'] ?? true);

        $start = microtime(true);

        try {
            $request = Http::timeout($timeout);

            if (! $verifySsl) {
                $request = $request->withoutVerifying();
            }

            $response      = $request->get($url);
            $responseTimeMs = (int) ((microtime(true) - $start) * 1000);

            if (! $response->successful()) {
                return CheckResultDTO::down(
                    "HTTP {$response->status()}",
                    $responseTimeMs
                );
            }

            $json = $response->json();

            if (! is_array($json)) {
                return CheckResultDTO::down('Invalid JSON response', $responseTimeMs);
            }

            // Overall check — top-level "status" field
            if ($component === 'overall') {
                $status = $json['status'] ?? null;

                if ($status === null) {
                    return CheckResultDTO::degraded('Missing "status" key in response', $responseTimeMs);
                }

                if (strtoupper((string) $status) !== strtoupper($okValue)) {
                    $details = $this->buildFailedComponents($json, $okValue);

                    return CheckResultDTO::down(
                        "status={$status}" . ($details ? " ({$details})" : ''),
                        $responseTimeMs
                    );
                }

                return CheckResultDTO::up($responseTimeMs, "status={$status}");
            }

            // Component-specific check
            if (! array_key_exists($component, $json)) {
                return CheckResultDTO::degraded(
                    "Component \"{$component}\" not found in response",
                    $responseTimeMs
                );
            }

            $componentData = $json[$component];

            // Can be a scalar or an object like {"status":"OK"}
            $componentStatus = is_array($componentData)
                ? ($componentData['status'] ?? null)
                : $componentData;

            if ($componentStatus === null) {
                return CheckResultDTO::degraded(
                    "No status for component \"{$component}\"",
                    $responseTimeMs
                );
            }

            if (strtoupper((string) $componentStatus) !== strtoupper($okValue)) {
                return CheckResultDTO::down(
                    "{$component}={$componentStatus}",
                    $responseTimeMs
                );
            }

            return CheckResultDTO::up($responseTimeMs, "{$component}={$componentStatus}");

        } catch (ConnectionException $e) {
            $responseTimeMs = (int) ((microtime(true) - $start) * 1000);

            return CheckResultDTO::down("Connection failed: {$e->getMessage()}", $responseTimeMs);
        } catch (\Throwable $e) {
            $responseTimeMs = (int) ((microtime(true) - $start) * 1000);

            return CheckResultDTO::down($e->getMessage(), $responseTimeMs);
        }
    }

    /**
     * Collects names of sub-components whose status is not OK,
     * for a richer error message on overall checks.
     */
    private function buildFailedComponents(array $json, string $okValue): string
    {
        $failed = [];

        foreach ($json as $key => $value) {
            if ($key === 'status') {
                continue;
            }

            $s = is_array($value) ? ($value['status'] ?? null) : $value;

            if ($s !== null && strtoupper((string) $s) !== strtoupper($okValue)) {
                $detail = "{$key}={$s}";

                if (is_array($value)) {
                    $message = $value['message'] ?? null;
                    $context = $value['context'] ?? null;
                    if (is_string($message) && $message !== '') {
                        $detail .= " ({$message})";
                    }
                    if (is_string($context) && $context !== '') {
                        $detail .= " [{$context}]";
                    }
                }

                $failed[] = $detail;
            }
        }

        return implode(', ', $failed);
    }
}
