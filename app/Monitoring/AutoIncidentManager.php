<?php

namespace App\Monitoring;

use App\Enums\IncidentImpact;
use App\Enums\IncidentStatus;
use App\Enums\MonitorStatus;
use App\Models\Incident;
use App\Models\Monitor;
use App\Monitoring\Support\Messages;
use Carbon\CarbonInterval;

/**
 * Opens an automatic incident when a monitor goes down and resolves it when it recovers
 * (config upstime.incidents.auto_create).
 */
class AutoIncidentManager
{
    public function sync(Monitor $monitor, MonitorStatus $previous, MonitorStatus $current, CheckResult $result, bool $announced): void
    {
        if (! config('upstime.incidents.auto_create')) {
            return;
        }

        if ($announced && $current === MonitorStatus::Down && $previous !== MonitorStatus::Down) {
            $this->open($monitor, $result);
        } elseif ($current->isOperational() && ! $previous->isOperational()) {
            $this->resolve($monitor);
        }
    }

    public function open(Monitor $monitor, CheckResult $result): ?Incident
    {
        if ($this->openIncident($monitor)) {
            return null;
        }

        $incident = Incident::create([
            'title' => Messages::get('incident.title', ['name' => $monitor->name]),
            'impact' => IncidentImpact::Major,
            'status' => IncidentStatus::Investigating,
            'is_auto' => true,
            'is_public' => (bool) $monitor->is_public,
            'started_at' => now(),
        ]);

        $incident->monitors()->attach($monitor);
        $incident->addUpdate(IncidentStatus::Investigating, Messages::get('incident.opened', [
            'name' => $monitor->name,
            'message' => $result->message ?: '-',
        ]));

        return $incident;
    }

    public function resolve(Monitor $monitor): ?Incident
    {
        $incident = $this->openIncident($monitor);

        if (! $incident) {
            return null;
        }

        $duration = CarbonInterval::seconds((int) $incident->started_at->diffInSeconds(now()))
            ->cascade()
            ->locale(Messages::locale())
            ->forHumans(['parts' => 2]);

        $incident->addUpdate(IncidentStatus::Resolved, Messages::get('incident.resolved', [
            'name' => $monitor->name,
            'duration' => $duration,
        ]));

        return $incident;
    }

    private function openIncident(Monitor $monitor): ?Incident
    {
        return $monitor->incidents()
            ->where('is_auto', true)
            ->unresolved()
            ->latest('started_at')
            ->first();
    }
}
