<?php

namespace App\Enums;

enum MaintenanceStatus: string
{
    case Scheduled = 'scheduled';
    case InProgress = 'in_progress';
    case Completed = 'completed';

    public function label(): string
    {
        return __('common.maintenance_status.'.$this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Scheduled => 'muted',
            self::InProgress => 'maintenance',
            self::Completed => 'up',
        };
    }
}
