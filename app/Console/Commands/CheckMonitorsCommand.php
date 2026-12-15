<?php

namespace App\Console\Commands;

use App\Jobs\RunMonitorCheck;
use App\Models\Monitor;
use App\Monitoring\MonitorRunner;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;

#[Signature('upstime:check {--monitor= : Only check the monitor with this ID (even if not due)} {--sync : Run checks inline instead of dispatching queue jobs}')]
#[Description('Run the checks of every due monitor (heartbeat monitors included)')]
class CheckMonitorsCommand extends Command
{
    public function handle(MonitorRunner $runner): int
    {
        $monitors = $this->monitors();

        if ($monitors === null) {
            $this->components->error('Monitor not found.');

            return self::FAILURE;
        }

        foreach ($monitors as $monitor) {
            if ($this->option('sync')) {
                $check = $runner->run($monitor);
                $this->line(sprintf('[%s] %s: %s %s', $check->status->value, $monitor->name, $check->response_time_ms !== null ? $check->response_time_ms.'ms' : '', (string) $check->message));
            } else {
                RunMonitorCheck::dispatch($monitor);
            }
        }

        $this->components->info(sprintf('%d monitor(s) %s.', $monitors->count(), $this->option('sync') ? 'checked' : 'queued'));

        return self::SUCCESS;
    }

    /** @return Collection<int, Monitor>|null */
    private function monitors(): ?Collection
    {
        if ($id = $this->option('monitor')) {
            $monitor = Monitor::find($id);

            return $monitor ? new Collection([$monitor]) : null;
        }

        return Monitor::query()->due()->orderBy('next_check_at')->get();
    }
}
