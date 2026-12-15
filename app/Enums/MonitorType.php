<?php

namespace App\Enums;

enum MonitorType: string
{
    case Http = 'http';
    case Keyword = 'keyword';
    case Ping = 'ping';
    case Tcp = 'tcp';
    case Ssl = 'ssl';
    case Heartbeat = 'heartbeat';

    public function label(): string
    {
        return __('common.monitor_types.'.$this->value);
    }

    public function icon(): string
    {
        return match ($this) {
            self::Http => 'world',
            self::Keyword => 'file-search',
            self::Ping => 'access-point',
            self::Tcp => 'plug-connected',
            self::Ssl => 'lock',
            self::Heartbeat => 'heartbeat',
        };
    }

    /** Whether the monitor is checked actively by the engine (pull) rather than pinged (push). */
    public function isActive(): bool
    {
        return $this !== self::Heartbeat;
    }

    public function needsPort(): bool
    {
        return $this === self::Tcp;
    }
}
