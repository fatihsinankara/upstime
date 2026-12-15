<?php

use Illuminate\Support\Facades\Schedule;

// Every 30 seconds (a single `schedule:run` cron entry per minute is enough), so the
// shortest allowed interval of 30 s really is honoured. Monitors that are not due are skipped.
Schedule::command('upstime:check')->everyThirtySeconds()->withoutOverlapping();

Schedule::command('upstime:prune')->daily();
