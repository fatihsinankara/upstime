<?php

namespace App\Monitoring\Checkers;

use App\Models\Monitor;
use App\Monitoring\CheckResult;

interface Checker
{
    /** Perform the check. Implementations should not throw for expected failures. */
    public function check(Monitor $monitor): CheckResult;
}
