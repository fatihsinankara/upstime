<?php

namespace App\Monitoring\Checkers;

use App\Models\Monitor;
use App\Monitoring\CheckResult;
use App\Monitoring\Support\ConnectionError;
use App\Monitoring\Support\Messages;
use App\Monitoring\Support\SslCertificateReader;
use App\Monitoring\Support\Target;
use Carbon\CarbonInterface;
use Throwable;

/**
 * Checks a TLS certificate: expired -> down, expiring within ssl_warn_days -> degraded.
 */
class SslChecker implements Checker
{
    public function __construct(private readonly SslCertificateReader $reader) {}

    public function check(Monitor $monitor): CheckResult
    {
        [$host, $port] = Target::hostAndPort($monitor, 443);

        if ($host === '') {
            return CheckResult::down(Messages::get('errors.missing_target'));
        }

        $timeout = max(1, (int) ($monitor->timeout ?: config('upstime.checks.default_timeout', 10)));
        $started = hrtime(true);

        try {
            $expiresAt = $this->reader->expiresAt($host, $port ?? 443, $timeout, $monitor->verify_ssl ?? true);
        } catch (Throwable $e) {
            return CheckResult::down(Messages::get('ssl.failed', ['detail' => ConnectionError::clean($e->getMessage())]));
        }

        $elapsed = (int) round((hrtime(true) - $started) / 1_000_000);

        return self::evaluate($expiresAt, $this->warnDays($monitor), $elapsed);
    }

    /** Map a certificate expiry date to a result. */
    public static function evaluate(CarbonInterface $expiresAt, int $warnDays, ?int $responseTimeMs = null): CheckResult
    {
        $daysLeft = self::daysLeft($expiresAt);
        $date = $expiresAt->toDateString();

        if ($expiresAt->isPast()) {
            return CheckResult::down(Messages::get('ssl.expired', ['date' => $date]), $responseTimeMs, sslExpiresAt: $expiresAt);
        }

        if ($daysLeft <= $warnDays) {
            return CheckResult::degraded(Messages::get('ssl.expiring', ['days' => $daysLeft, 'date' => $date]), $responseTimeMs, sslExpiresAt: $expiresAt);
        }

        return CheckResult::up(Messages::get('ssl.valid', ['days' => $daysLeft, 'date' => $date]), $responseTimeMs, sslExpiresAt: $expiresAt);
    }

    public static function daysLeft(CarbonInterface $expiresAt): int
    {
        return (int) floor(now()->diffInDays($expiresAt, false));
    }

    private function warnDays(Monitor $monitor): int
    {
        return (int) ($monitor->ssl_warn_days ?? config('upstime.ssl.default_warn_days', 14));
    }
}
