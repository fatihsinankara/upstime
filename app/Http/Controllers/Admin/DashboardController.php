<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MonitorStatus;
use App\Http\Controllers\Controller;
use App\Models\Check;
use App\Models\Incident;
use App\Models\Maintenance;
use App\Models\Monitor;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $monitors = Monitor::with('group')->get();
        $active = $monitors->where('is_active', true);

        $stats = [
            'total' => $monitors->count(),
            'up' => $active->filter(fn (Monitor $m) => $m->status === MonitorStatus::Up)->count(),
            'down' => $active->filter(fn (Monitor $m) => $m->status === MonitorStatus::Down)->count(),
            'maintenance' => $active->filter(fn (Monitor $m) => $m->status === MonitorStatus::Maintenance)->count(),
            'degraded' => $active->filter(fn (Monitor $m) => $m->status === MonitorStatus::Degraded)->count(),
            'paused' => $monitors->where('is_active', false)->count(),
        ];

        $problems = $active
            ->filter(fn (Monitor $m) => in_array($m->status, [MonitorStatus::Down, MonitorStatus::Degraded], true))
            ->sortByDesc(fn (Monitor $m) => $m->status->severity())
            ->values();

        return view('admin.dashboard', [
            'stats' => $stats,
            'problems' => $problems,
            'incidents' => Incident::unresolved()->with('monitors')->latest('started_at')->limit(5)->get(),
            'maintenances' => Maintenance::query()->where('ends_at', '>=', now())->orderBy('starts_at')->limit(5)->get(),
            'checks' => Check::with('monitor')->latest('checked_at')->limit(10)->get(),
        ]);
    }
}
