<?php

namespace App\Services\Monitor\Checkers;

use App\Models\ServiceCheck;
use App\Services\Monitor\CheckResultDTO;

class SmtpChecker
{
    public function check(ServiceCheck $check): CheckResultDTO
    {
        $config = $check->config ?? [];
        $timeout = (int) ($config['timeout'] ?? 8);
        $port = $check->port ?? 25;
        $host = $check->host;
        $requiresStartTls = (bool) ($config['starttls'] ?? ($config['tls'] ?? false));
        $implicitTls = (bool) ($config['implicit_tls'] ?? false);
        $connectHost = $implicitTls ? "ssl://{$host}" : $host;

        $start = microtime(true);
        $socket = @fsockopen($connectHost, $port, $errno, $errstr, $timeout);
        $responseTimeMs = (int) ((microtime(true) - $start) * 1000);

        if ($socket === false) {
            return CheckResultDTO::down("SMTP {$host}:{$port} - {$errstr} ({$errno})", $responseTimeMs);
        }

        stream_set_timeout($socket, $timeout);

        try {
            [$code, $message] = $this->readResponse($socket);
            if ($code !== 220) {
                fclose($socket);

                return CheckResultDTO::down("SMTP greeting error: {$message}", $responseTimeMs);
            }

            fwrite($socket, "EHLO ping-pong-monitor.local\r\n");
            [$ehloCode, $ehloMessage] = $this->readResponse($socket);
            if ($ehloCode !== 250) {
                fclose($socket);

                return CheckResultDTO::down("SMTP EHLO failed: {$ehloMessage}", $responseTimeMs);
            }

            if ($requiresStartTls) {
                fwrite($socket, "STARTTLS\r\n");
                [$tlsCode, $tlsMessage] = $this->readResponse($socket);
                if ($tlsCode !== 220) {
                    fclose($socket);

                    return CheckResultDTO::down("SMTP STARTTLS failed: {$tlsMessage}", $responseTimeMs);
                }

                $tlsEnabled = @stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
                if ($tlsEnabled !== true) {
                    fclose($socket);

                    return CheckResultDTO::down('SMTP TLS handshake failed', $responseTimeMs);
                }

                fwrite($socket, "EHLO ping-pong-monitor.local\r\n");
                [$secureEhloCode, $secureEhloMessage] = $this->readResponse($socket);
                if ($secureEhloCode !== 250) {
                    fclose($socket);

                    return CheckResultDTO::down("SMTP EHLO after TLS failed: {$secureEhloMessage}", $responseTimeMs);
                }
            }

            fwrite($socket, "QUIT\r\n");
            fclose($socket);

            $mode = $requiresStartTls ? 'STARTTLS' : ($implicitTls ? 'TLS' : 'plain');

            return CheckResultDTO::up($responseTimeMs, "SMTP {$host}:{$port} ok ({$mode})");
        } catch (\Throwable $e) {
            fclose($socket);

            return CheckResultDTO::down("SMTP error: {$e->getMessage()}", $responseTimeMs);
        }
    }

    private function readResponse($socket): array
    {
        $buffer = '';
        $code = 0;

        while (($line = fgets($socket, 1024)) !== false) {
            $buffer .= trim($line).' ';

            if (preg_match('/^(\d{3})([\s-])/', $line, $matches)) {
                $code = (int) $matches[1];

                if ($matches[2] === ' ') {
                    return [$code, trim($buffer)];
                }
            }
        }

        return [$code, trim($buffer) ?: 'empty response'];
    }
}
