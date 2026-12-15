<?php

namespace App\Services\StatusPage;

use Carbon\CarbonImmutable;

/** One day of a monitor's uptime history bar. */
final readonly class DayBar
{
    /**
     * @param  list<string>  $incidents  titles of public incidents touching that day
     */
    public function __construct(
        public CarbonImmutable $date,
        public ?float $uptime,
        public int $downtimeSeconds,
        public array $incidents = [],
    ) {}

    /** Color token: empty (no data), up (100%), degraded (>= 99%), down (below). */
    public function color(): string
    {
        return match (true) {
            $this->uptime === null => 'empty',
            $this->uptime >= 100 => 'up',
            $this->uptime >= 99 => 'degraded',
            default => 'down',
        };
    }

    /** Pre-formatted, translated payload for the Alpine tooltip. */
    public function toTooltip(): array
    {
        return [
            'date' => $this->date->translatedFormat('j M Y, D'),
            'dot' => Tone::bg($this->color()),
            'uptime' => $this->uptime === null ? __('status.no_data') : Format::percent($this->uptime),
            'downtime' => $this->uptime !== null && $this->downtimeSeconds > 0
                ? __('status.downtime', ['duration' => Format::duration($this->downtimeSeconds)])
                : null,
            'incidents' => $this->incidents,
        ];
    }
}
