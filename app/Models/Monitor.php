<?php

namespace App\Models;

use App\Enums\KeywordMode;
use App\Enums\MonitorStatus;
use App\Enums\MonitorType;
use Database\Factories\MonitorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

#[Fillable([
    'group_id', 'name', 'description', 'type', 'target', 'port',
    'method', 'headers', 'body', 'expected_status', 'verify_ssl', 'follow_redirects',
    'keyword', 'keyword_mode',
    'interval_seconds', 'timeout', 'retries',
    'ssl_warn_days', 'heartbeat_grace',
    'is_active', 'is_public', 'notify', 'sort_order',
])]
#[Hidden(['heartbeat_token', 'headers', 'body'])]
class Monitor extends Model
{
    /** @use HasFactory<MonitorFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => 'pending',
        'method' => 'GET',
        'expected_status' => '200-299',
        'keyword_mode' => 'contains',
    ];

    protected static function booted(): void
    {
        static::saving(function (Monitor $monitor) {
            if ($monitor->type === MonitorType::Heartbeat && blank($monitor->heartbeat_token)) {
                $monitor->heartbeat_token = Str::random(32);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'type' => MonitorType::class,
            'status' => MonitorStatus::class,
            'keyword_mode' => KeywordMode::class,
            'headers' => 'array',
            'verify_ssl' => 'boolean',
            'follow_redirects' => 'boolean',
            'is_active' => 'boolean',
            'is_public' => 'boolean',
            'notify' => 'boolean',
            'port' => 'integer',
            'interval_seconds' => 'integer',
            'timeout' => 'integer',
            'retries' => 'integer',
            'failure_count' => 'integer',
            'last_response_time' => 'integer',
            'ssl_warn_days' => 'integer',
            'heartbeat_grace' => 'integer',
            'ssl_expires_at' => 'datetime',
            'last_heartbeat_at' => 'datetime',
            'last_checked_at' => 'datetime',
            'next_check_at' => 'datetime',
            'last_status_change_at' => 'datetime',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function checks(): HasMany
    {
        return $this->hasMany(Check::class);
    }

    public function dailyStats(): HasMany
    {
        return $this->hasMany(DailyStat::class);
    }

    public function incidents(): BelongsToMany
    {
        return $this->belongsToMany(Incident::class);
    }

    public function maintenances(): BelongsToMany
    {
        return $this->belongsToMany(Maintenance::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class)->orderBy('sort_order')->orderBy('name');
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function scopePublic(Builder $query): void
    {
        $query->where('is_public', true);
    }

    /**
     * Active monitors whose next check is due.
     *
     * next_check_at is set when a check *finishes* (a little after the scheduler tick that
     * started it), so a small tolerance keeps a 60 s monitor on the next tick instead of
     * slipping a whole tick later.
     */
    public function scopeDue(Builder $query): void
    {
        $dueBy = now()->addSeconds(max(0, (int) config('upstime.checks.due_tolerance', 10)));

        $query->active()
            ->where(fn (Builder $q) => $q->whereNull('next_check_at')->orWhere('next_check_at', '<=', $dueBy));
    }

    public function isUnderMaintenance(): bool
    {
        return $this->maintenances()
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>=', now())
            ->exists();
    }

    public function heartbeatUrl(): ?string
    {
        return $this->heartbeat_token ? url('/heartbeat/'.$this->heartbeat_token) : null;
    }

    /** Status shown publicly: paused monitors are hidden as "pending". */
    public function publicStatus(): MonitorStatus
    {
        return $this->is_active ? $this->status : MonitorStatus::Paused;
    }

    /**
     * Worst status of a set of monitors.
     *
     * @param  Collection<int, Monitor>  $monitors
     */
    public static function worstStatus(Collection $monitors): MonitorStatus
    {
        return $monitors
            ->map(fn (Monitor $m) => $m->publicStatus())
            ->sortByDesc(fn (MonitorStatus $s) => $s->severity())
            ->first() ?? MonitorStatus::Up;
    }
}
