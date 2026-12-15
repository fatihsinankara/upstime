<?php

namespace App\Events;

use App\Enums\MonitorStatus;
use App\Models\Monitor;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired by the monitoring engine whenever a monitor's status changes
 * (e.g. up -> down, down -> up). Not fired while under maintenance.
 */
class MonitorStatusChanged
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Monitor $monitor,
        public MonitorStatus $previous,
        public MonitorStatus $current,
        public ?string $message = null,
    ) {}

    public function wentDown(): bool
    {
        return $this->current === MonitorStatus::Down;
    }

    public function recovered(): bool
    {
        return $this->previous === MonitorStatus::Down && $this->current->isOperational();
    }
}
