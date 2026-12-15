<?php

namespace App\Monitoring\Checkers;

use App\Models\Monitor;
use App\Monitoring\CheckResult;
use App\Monitoring\Support\Messages;
use Carbon\CarbonInterface;

/**
 * Push monitor: down when no ping arrived within interval + grace
 * (counted from the last ping, or from creation when never pinged).
 */
class HeartbeatChecker implements Checker
{
    public function check(Monitor $monitor): CheckResult
    {
        $last = $monitor->last_heartbeat_at;

        if ($this->deadline($monitor)->isPast()) {
            return CheckResult::down($last
                ? Messages::get('heartbeat.overdue', ['time' => $last->toDateTimeString()])
                : Messages::get('heartbeat.never'));
        }

        return CheckResult::up($last
            ? Messages::get('heartbeat.ok', ['time' => $last->toDateTimeString()])
            : Messages::get('heartbeat.waiting'));
    }

    /** Moment after which the monitor is considered overdue. */
    public static function deadline(Monitor $monitor): CarbonInterface
    {
        $reference = $monitor->last_heartbeat_at ?? $monitor->created_at ?? now();
        $grace = $monitor->heartbeat_grace ?? (int) config('upstime.heartbeat.default_grace', 300);
        $interval = $monitor->interval_seconds ?: (int) config('upstime.checks.default_interval', 60);

        return $reference->copy()->addSeconds($interval + $grace);
    }
}
