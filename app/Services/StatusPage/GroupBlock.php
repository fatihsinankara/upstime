<?php

namespace App\Services\StatusPage;

use App\Enums\MonitorStatus;
use App\Models\Group;

/** A visible group (or the "other" block when $group is null) with its monitor rows. */
final readonly class GroupBlock
{
    /**
     * @param  list<MonitorRow>  $rows
     */
    public function __construct(
        public ?Group $group,
        public array $rows,
    ) {}

    public function key(): string
    {
        return $this->group ? 'g'.$this->group->id : 'other';
    }

    public function name(): string
    {
        return $this->group?->name ?? __('status.other_services');
    }

    public function collapsedByDefault(): bool
    {
        return (bool) $this->group?->is_collapsed;
    }

    /** Worst status among the rows. */
    public function status(): MonitorStatus
    {
        return collect($this->rows)
            ->map(fn (MonitorRow $row) => $row->status)
            ->sortByDesc(fn (MonitorStatus $status) => $status->severity())
            ->first() ?? MonitorStatus::Up;
    }

    public function toApi(): array
    {
        return [
            'id' => $this->group?->id,
            'name' => $this->name(),
            'status' => $this->status()->value,
            'monitors' => array_map(fn (MonitorRow $row) => $row->toApi(), $this->rows),
        ];
    }
}
