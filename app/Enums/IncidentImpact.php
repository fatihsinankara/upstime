<?php

namespace App\Enums;

enum IncidentImpact: string
{
    case None = 'none';
    case Minor = 'minor';
    case Major = 'major';
    case Critical = 'critical';

    public function label(): string
    {
        return __('common.incident_impact.'.$this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::None => 'muted',
            self::Minor => 'degraded',
            self::Major, self::Critical => 'down',
        };
    }
}
