<?php

namespace App\Events;

use App\Models\Monitor;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired (at most once a day per monitor) when a certificate expires
 * within the monitor's ssl_warn_days.
 */
class SslCertificateExpiring
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Monitor $monitor,
        public int $daysLeft,
    ) {}
}
