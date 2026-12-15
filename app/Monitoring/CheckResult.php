<?php

namespace App\Monitoring;

use App\Enums\MonitorStatus;
use Carbon\CarbonInterface;

/**
 * Outcome of a single check, produced by a checker and persisted by the state service.
 */
final readonly class CheckResult
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public MonitorStatus $status,
        public ?int $responseTimeMs = null,
        public ?int $statusCode = null,
        public ?string $message = null,
        public ?CarbonInterface $sslExpiresAt = null,
        public array $meta = [],
    ) {}

    public static function up(?string $message = null, ?int $responseTimeMs = null, ?int $statusCode = null, ?CarbonInterface $sslExpiresAt = null): self
    {
        return new self(MonitorStatus::Up, $responseTimeMs, $statusCode, $message, $sslExpiresAt);
    }

    public static function degraded(?string $message = null, ?int $responseTimeMs = null, ?int $statusCode = null, ?CarbonInterface $sslExpiresAt = null): self
    {
        return new self(MonitorStatus::Degraded, $responseTimeMs, $statusCode, $message, $sslExpiresAt);
    }

    public static function down(?string $message = null, ?int $responseTimeMs = null, ?int $statusCode = null, ?CarbonInterface $sslExpiresAt = null): self
    {
        return new self(MonitorStatus::Down, $responseTimeMs, $statusCode, $message, $sslExpiresAt);
    }

    public function withStatus(MonitorStatus $status, ?string $message = null): self
    {
        return new self($status, $this->responseTimeMs, $this->statusCode, $message ?? $this->message, $this->sslExpiresAt, $this->meta);
    }

    public function isSuccessful(): bool
    {
        return $this->status->isOperational();
    }

    public function isFailure(): bool
    {
        return $this->status === MonitorStatus::Down;
    }
}
