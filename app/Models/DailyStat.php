<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['monitor_id', 'date', 'total_checks', 'up_checks', 'avg_response_ms', 'downtime_seconds'])]
class DailyStat extends Model
{
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'total_checks' => 'integer',
            'up_checks' => 'integer',
            'avg_response_ms' => 'integer',
            'downtime_seconds' => 'integer',
        ];
    }

    public function monitor(): BelongsTo
    {
        return $this->belongsTo(Monitor::class);
    }

    /** Uptime percentage for the day, or null when there is no data. */
    public function uptimePercentage(): ?float
    {
        return $this->total_checks > 0
            ? round($this->up_checks / $this->total_checks * 100, 2)
            : null;
    }
}
