<?php

namespace App\Monitoring;

use App\Enums\MonitorStatus;
use App\Models\Check;
use App\Models\Monitor;
use App\Monitoring\Support\ConnectionError;
use App\Monitoring\Support\Messages;
use Throwable;

/**
 * Runs a monitor's check right now, persists it and updates the monitor state.
 */
class MonitorRunner
{
    public function __construct(
        private readonly CheckerResolver $checkers,
        private readonly MonitorStateService $state,
    ) {}

    public function run(Monitor $monitor): Check
    {
        return $this->state->record($monitor, $this->perform($monitor));
    }

    /** Execute the checker without persisting anything. */
    public function perform(Monitor $monitor): CheckResult
    {
        try {
            $result = $this->checkers->for($monitor->type)->check($monitor);
        } catch (Throwable $e) {
            report($e);

            return CheckResult::down(Messages::get('errors.unexpected', ['detail' => ConnectionError::clean($e->getMessage())]));
        }

        return $this->applyDegradedThreshold($result);
    }

    private function applyDegradedThreshold(CheckResult $result): CheckResult
    {
        $threshold = (int) config('upstime.checks.degraded_threshold_ms', 0);

        if ($threshold <= 0 || $result->status !== MonitorStatus::Up || $result->responseTimeMs === null || $result->responseTimeMs <= $threshold) {
            return $result;
        }

        return $result->withStatus(MonitorStatus::Degraded, Messages::get('degraded.slow', [
            'ms' => $result->responseTimeMs,
            'threshold' => $threshold,
        ]));
    }
}
