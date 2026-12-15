<?php

namespace App\Http\Controllers;

use App\Enums\MonitorType;
use App\Models\Monitor;
use App\Monitoring\CheckResult;
use App\Monitoring\MonitorStateService;
use App\Monitoring\Support\Messages;
use Illuminate\Http\JsonResponse;

/** Push endpoint: cron jobs/workers call /heartbeat/{token} to report they are alive. */
class HeartbeatController extends Controller
{
    public function __invoke(string $token, MonitorStateService $state): JsonResponse
    {
        $monitor = Monitor::query()
            ->active()
            ->where('type', MonitorType::Heartbeat)
            ->where('heartbeat_token', $token)
            ->firstOrFail();

        $monitor->forceFill(['last_heartbeat_at' => now()])->save();

        $state->record($monitor, CheckResult::up(Messages::get('heartbeat.received')));

        return response()->json(['ok' => true]);
    }
}
