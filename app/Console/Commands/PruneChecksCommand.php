<?php

namespace App\Console\Commands;

use App\Models\Check;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('upstime:prune {--days= : Keep this many days of checks (defaults to upstime.retention.checks_days)}')]
#[Description('Delete raw check rows older than the retention period (daily stats are kept)')]
class PruneChecksCommand extends Command
{
    public function handle(): int
    {
        $days = (int) ($this->option('days') ?? config('upstime.retention.checks_days', 30));

        if ($days < 1) {
            $this->components->error('Retention must be at least 1 day.');

            return self::FAILURE;
        }

        $deleted = Check::query()->where('checked_at', '<', now()->subDays($days))->delete();

        $this->components->info("Deleted {$deleted} check(s) older than {$days} day(s).");

        return self::SUCCESS;
    }
}
