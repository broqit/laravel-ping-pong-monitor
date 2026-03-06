<?php

namespace App\Services\Monitor;

class CheckResultDTO
{
    public function __construct(
        public readonly string $status,  // up, down, degraded
        public readonly ?int $responseTimeMs = null,
        public readonly ?string $message = null,
    ) {}

    public static function up(int $responseTimeMs, ?string $message = null): self
    {
        return new self('up', $responseTimeMs, $message);
    }

    public static function down(string $message, ?int $responseTimeMs = null): self
    {
        return new self('down', $responseTimeMs, $message);
    }

    public static function degraded(string $message, ?int $responseTimeMs = null): self
    {
        return new self('degraded', $responseTimeMs, $message);
    }

    public function isUp(): bool
    {
        return $this->status === 'up';
    }
}
