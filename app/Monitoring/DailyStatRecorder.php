<?php

namespace App\Monitoring;

use App\Enums\MonitorStatus;
use App\Models\DailyStat;
use App\Models\Monitor;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Keeps the per-day aggregate of a monitor up to date (portable: find-or-create, then update).
 */
class DailyStatRecorder
{
    /** Check statuses that count as "up" for uptime percentages. */
    private const UP_STATUSES = [MonitorStatus::Up, MonitorStatus::Degraded, MonitorStatus::Maintenance];

    public function record(Monitor $monitor, MonitorStatus $checkStatus, ?int $responseTimeMs, int $downtimeSeconds, CarbonInterface $at): DailyStat
    {
        $stat = $this->forDay($monitor, $at);
        $previousTotal = (int) $stat->total_checks;

        $stat->total_checks = $previousTotal + 1;
        $stat->up_checks = (int) $stat->up_checks + (in_array($checkStatus, self::UP_STATUSES, true) ? 1 : 0);
        $stat->downtime_seconds = (int) $stat->downtime_seconds + max(0, $downtimeSeconds);

        if ($responseTimeMs !== null) {
            $stat->avg_response_ms = $stat->avg_response_ms === null || $previousTotal === 0
                ? $responseTimeMs
                : (int) round(($stat->avg_response_ms * $previousTotal + $responseTimeMs) / ($previousTotal + 1));
        }

        $stat->save();

        return $stat;
    }

    private function forDay(Monitor $monitor, CarbonInterface $at): DailyStat
    {
        $day = $at->copy()->startOfDay();

        $existing = $this->find($monitor, $day);

        if ($existing) {
            return $existing;
        }

        try {
            // Nested transaction = savepoint, so a duplicate insert doesn't abort an outer Postgres transaction.
            return DB::transaction(fn () => DailyStat::create([
                'monitor_id' => $monitor->getKey(),
                'date' => $day,
                'total_checks' => 0,
                'up_checks' => 0,
                'downtime_seconds' => 0,
            ]));
        } catch (UniqueConstraintViolationException $e) {
            // Created concurrently by another worker.
            return $this->find($monitor, $day) ?? throw $e;
        }
    }

    private function find(Monitor $monitor, CarbonInterface $day): ?DailyStat
    {
        return DailyStat::query()
            ->where('monitor_id', $monitor->getKey())
            ->whereDate('date', $day->toDateString())
            ->first();
    }
}
