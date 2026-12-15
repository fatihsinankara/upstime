<?php

namespace App\Monitoring;

use App\Enums\MonitorStatus;
use App\Enums\MonitorType;
use App\Events\MonitorStatusChanged;
use App\Events\SslCertificateExpiring;
use App\Models\Check;
use App\Models\Monitor;
use App\Monitoring\Checkers\HeartbeatChecker;
use App\Monitoring\Checkers\SslChecker;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Persists a check result and moves the monitor through its state machine:
 * retries, maintenance suppression, status change events, daily stats,
 * automatic incidents and SSL expiry warnings.
 */
class MonitorStateService
{
    /** Down heartbeat monitors are re-evaluated at least this often (seconds). */
    private const MAX_DOWN_HEARTBEAT_RECHECK = 300;

    public function __construct(
        private readonly DailyStatRecorder $stats,
        private readonly AutoIncidentManager $incidents,
    ) {}

    public function record(Monitor $monitor, CheckResult $result): Check
    {
        $now = now();
        $previous = $monitor->status ?? MonitorStatus::Pending;
        $previousCheckedAt = $monitor->last_checked_at;
        $inMaintenance = $monitor->isUnderMaintenance();

        $checkStatus = $inMaintenance ? MonitorStatus::Maintenance : $result->status;
        [$current, $failureCount] = $this->transition($monitor, $result, $inMaintenance);
        $changed = $current !== $previous;

        $check = DB::transaction(function () use ($monitor, $result, $now, $checkStatus, $current, $failureCount, $changed, $previousCheckedAt) {
            $check = $monitor->checks()->create([
                'status' => $checkStatus,
                'response_time_ms' => $result->responseTimeMs,
                'status_code' => $result->statusCode,
                'message' => $result->message,
                'checked_at' => $now,
            ]);

            $monitor->forceFill([
                'status' => $current,
                'failure_count' => $failureCount,
                'last_response_time' => $result->responseTimeMs,
                'last_message' => $result->message,
                'last_checked_at' => $now,
                'last_status_change_at' => $changed ? $now : $monitor->last_status_change_at,
                'ssl_expires_at' => $result->sslExpiresAt ?? $monitor->ssl_expires_at,
            ]);

            $monitor->next_check_at = $this->nextCheckAt($monitor, $current, $now);
            $monitor->save();

            $this->stats->record(
                $monitor,
                $checkStatus,
                $result->responseTimeMs,
                $current === MonitorStatus::Down ? $this->downtimeSince($monitor, $previousCheckedAt, $now) : 0,
                $now,
            );

            return $check;
        });

        if ($changed && $this->shouldAnnounce($previous, $current)) {
            MonitorStatusChanged::dispatch($monitor, $previous, $current, $result->message);
        }

        $this->incidents->sync($monitor, $previous, $current, $result, $this->shouldAnnounce($previous, $current));
        $this->warnAboutExpiringCertificate($monitor, $result);

        return $check;
    }

    /**
     * Compute the next monitor status and failure counter.
     *
     * A failing monitor becomes down only after max(1, retries) consecutive
     * failures; until then it keeps its previous status.
     *
     * @return array{0: MonitorStatus, 1: int}
     */
    private function transition(Monitor $monitor, CheckResult $result, bool $inMaintenance): array
    {
        if ($inMaintenance) {
            return [MonitorStatus::Maintenance, 0];
        }

        if (! $result->isFailure()) {
            return [$result->status, 0];
        }

        $failures = (int) $monitor->failure_count + 1;

        if ($failures >= $this->failureThreshold($monitor)) {
            return [MonitorStatus::Down, $failures];
        }

        $previous = $monitor->status ?? MonitorStatus::Pending;

        return [$previous === MonitorStatus::Paused ? MonitorStatus::Pending : $previous, $failures];
    }

    private function failureThreshold(Monitor $monitor): int
    {
        // Heartbeat monitors already have a grace period: no extra retries.
        if ($monitor->type === MonitorType::Heartbeat) {
            return 1;
        }

        return max(1, (int) ($monitor->retries ?? config('upstime.checks.default_retries', 2)));
    }

    /** Status changes worth announcing (events, notifications, incidents). */
    private function shouldAnnounce(MonitorStatus $previous, MonitorStatus $current): bool
    {
        // Entering maintenance/paused, or leaving paused, is never news.
        if (in_array($current, [MonitorStatus::Maintenance, MonitorStatus::Paused], true) || $previous === MonitorStatus::Paused) {
            return false;
        }

        // A new monitor coming up, or a monitor healthy after maintenance, is not news.
        // Maintenance -> down IS announced: the window ended and the service is failing.
        return ! (in_array($previous, [MonitorStatus::Pending, MonitorStatus::Maintenance], true) && $current->isOperational());
    }

    private function nextCheckAt(Monitor $monitor, MonitorStatus $current, CarbonInterface $now): CarbonInterface
    {
        $interval = max(1, (int) ($monitor->interval_seconds ?: config('upstime.checks.default_interval', 60)));

        if ($monitor->type !== MonitorType::Heartbeat) {
            return $now->copy()->addSeconds($interval);
        }

        // Heartbeats: evaluate right when the ping would become overdue.
        if ($current !== MonitorStatus::Down) {
            $deadline = HeartbeatChecker::deadline($monitor)->copy()->addSecond();

            return $deadline->greaterThan($now) ? $deadline : $now->copy()->addSeconds($interval);
        }

        return $now->copy()->addSeconds(min($interval, self::MAX_DOWN_HEARTBEAT_RECHECK));
    }

    /** Downtime to add for this check, never crossing midnight and ignoring scheduler gaps. */
    private function downtimeSince(Monitor $monitor, ?CarbonInterface $previousCheckedAt, CarbonInterface $now): int
    {
        if ($previousCheckedAt === null) {
            return 0;
        }

        $from = $previousCheckedAt->greaterThan($now->copy()->startOfDay()) ? $previousCheckedAt : $now->copy()->startOfDay();
        $cap = max(2 * (int) ($monitor->interval_seconds ?: 60), 600);

        return (int) min(max(0, $from->diffInSeconds($now)), $cap);
    }

    private function warnAboutExpiringCertificate(Monitor $monitor, CheckResult $result): void
    {
        if ($result->sslExpiresAt === null) {
            return;
        }

        $daysLeft = SslChecker::daysLeft($result->sslExpiresAt);
        $warnDays = (int) ($monitor->ssl_warn_days ?? config('upstime.ssl.default_warn_days', 14));

        if ($daysLeft > $warnDays) {
            return;
        }

        $key = 'upstime:ssl-expiring:'.$monitor->getKey().':'.now()->toDateString();

        if (Cache::add($key, true, now()->endOfDay())) {
            SslCertificateExpiring::dispatch($monitor, $daysLeft);
        }
    }
}
