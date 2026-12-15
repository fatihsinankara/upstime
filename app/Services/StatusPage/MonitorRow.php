<?php

namespace App\Services\StatusPage;

use App\Enums\MonitorStatus;
use App\Models\Monitor;

/** A public monitor with its current status and uptime history. */
final readonly class MonitorRow
{
    /**
     * @param  list<DayBar>  $days  oldest first
     */
    public function __construct(
        public Monitor $monitor,
        public MonitorStatus $status,
        public ?float $uptime,
        public array $days,
    ) {}

    public function tooltips(): array
    {
        return array_map(fn (DayBar $day) => $day->toTooltip(), $this->days);
    }

    public function toApi(): array
    {
        return [
            'id' => $this->monitor->id,
            'name' => $this->monitor->name,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'uptime' => $this->uptime,
            'tags' => $this->monitor->tags
                ->map(fn ($tag) => ['name' => $tag->name, 'color' => $tag->color->value])
                ->values()->all(),
        ];
    }
}
