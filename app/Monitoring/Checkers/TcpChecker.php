<?php

namespace App\Monitoring\Checkers;

use App\Models\Monitor;
use App\Monitoring\CheckResult;
use App\Monitoring\Support\ConnectionError;
use App\Monitoring\Support\Messages;
use App\Monitoring\Support\Target;

/** Opens a TCP connection to host:port and measures the connect time. */
class TcpChecker implements Checker
{
    public function check(Monitor $monitor): CheckResult
    {
        [$host, $port] = Target::hostAndPort($monitor);

        if ($host === '' || $port === null) {
            return CheckResult::down(Messages::get('errors.missing_target'));
        }

        $timeout = max(1, (int) ($monitor->timeout ?: config('upstime.checks.default_timeout', 10)));
        $errorMessage = null;
        $started = hrtime(true);

        set_error_handler(function (int $severity, string $message) use (&$errorMessage) {
            $errorMessage = $message;

            return true;
        });

        try {
            $socket = stream_socket_client(
                'tcp://'.Target::formatHost($host).':'.$port,
                $errno,
                $errstr,
                $timeout,
            );
        } finally {
            restore_error_handler();
        }

        $elapsed = (int) round((hrtime(true) - $started) / 1_000_000);

        if ($socket === false) {
            $detail = ConnectionError::describe(trim($errstr ?: (string) $errorMessage) ?: 'error '.$errno, $timeout);

            return CheckResult::down(Messages::get('tcp.failed', ['port' => $port, 'detail' => $detail]), $elapsed);
        }

        fclose($socket);

        return CheckResult::up(Messages::get('tcp.ok', ['port' => $port]), $elapsed);
    }
}
