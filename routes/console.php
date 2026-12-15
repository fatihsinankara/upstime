<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('upstime:check')->everyMinute()->withoutOverlapping();

Schedule::command('upstime:prune')->daily();
