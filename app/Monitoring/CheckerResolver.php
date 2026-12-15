<?php

namespace App\Monitoring;

use App\Enums\MonitorType;
use App\Monitoring\Checkers\Checker;
use App\Monitoring\Checkers\HeartbeatChecker;
use App\Monitoring\Checkers\HttpChecker;
use App\Monitoring\Checkers\KeywordChecker;
use App\Monitoring\Checkers\PingChecker;
use App\Monitoring\Checkers\SslChecker;
use App\Monitoring\Checkers\TcpChecker;
use Illuminate\Contracts\Container\Container;

/** Resolves the checker for a monitor type through the container (so tests can swap them). */
class CheckerResolver
{
    public function __construct(private readonly Container $container) {}

    public function for(MonitorType $type): Checker
    {
        return $this->container->make(match ($type) {
            MonitorType::Http => HttpChecker::class,
            MonitorType::Keyword => KeywordChecker::class,
            MonitorType::Ping => PingChecker::class,
            MonitorType::Tcp => TcpChecker::class,
            MonitorType::Ssl => SslChecker::class,
            MonitorType::Heartbeat => HeartbeatChecker::class,
        });
    }
}
