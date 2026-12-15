<?php

namespace App\Jobs;

use App\Models\Monitor;
use App\Monitoring\MonitorRunner;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Runs one monitor check on the queue. Only one pending/running job per monitor. */
class RunMonitorCheck implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    /** Seconds the uniqueness lock is held if the job never finishes. */
    public int $uniqueFor = 300;

    public function __construct(public Monitor $monitor)
    {
        $this->onQueue(config('upstime.checks.queue', 'default'));
        $this->timeout = max(30, (int) $monitor->timeout + 30);
    }

    public function uniqueId(): string
    {
        return (string) $this->monitor->getKey();
    }

    public function handle(MonitorRunner $runner): void
    {
        $monitor = $this->monitor->fresh();

        if ($monitor === null || ! $monitor->is_active) {
            return;
        }

        $runner->run($monitor);
    }
}
