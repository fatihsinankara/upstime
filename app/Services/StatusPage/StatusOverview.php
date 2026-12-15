<?php

namespace App\Services\StatusPage;

use App\Models\Incident;
use App\Models\Maintenance;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/** Everything the public home page needs, computed once by StatusPageQuery. */
final readonly class StatusOverview
{
    /**
     * @param  list<GroupBlock>  $groups
     * @param  Collection<int, Incident>  $activeIncidents
     * @param  Collection<int, Maintenance>  $maintenances  in progress + upcoming
     * @param  Collection<string, Collection<int, Incident>>  $recentIncidents  keyed by Y-m-d, newest day first
     */
    public function __construct(
        public OverallStatus $overall,
        public array $groups,
        public Collection $activeIncidents,
        public Collection $maintenances,
        public Collection $recentIncidents,
        public CarbonInterface $updatedAt,
        public int $historyDays,
    ) {}

    public function hasMonitors(): bool
    {
        return $this->groups !== [];
    }

    public function toApi(): array
    {
        return [
            'status' => [
                'code' => $this->overall->value,
                'label' => $this->overall->label(),
            ],
            'updated_at' => $this->updatedAt->toIso8601String(),
            'history_days' => $this->historyDays,
            'groups' => array_map(fn (GroupBlock $block) => $block->toApi(), $this->groups),
            'incidents' => $this->activeIncidents->map(fn (Incident $incident) => [
                'id' => $incident->id,
                'title' => $incident->title,
                'status' => $incident->status->value,
                'impact' => $incident->impact->value,
                'started_at' => $incident->started_at->toIso8601String(),
                'latest_update' => $incident->updates->first()?->message,
                'url' => route('status.incidents.show', $incident),
            ])->values()->all(),
            'maintenances' => $this->maintenances->map(fn (Maintenance $maintenance) => [
                'id' => $maintenance->id,
                'title' => $maintenance->title,
                'status' => $maintenance->status()->value,
                'starts_at' => $maintenance->starts_at->toIso8601String(),
                'ends_at' => $maintenance->ends_at->toIso8601String(),
                'url' => route('status.maintenances.show', $maintenance),
            ])->values()->all(),
        ];
    }
}
