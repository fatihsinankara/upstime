<?php

namespace App\Models;

use App\Enums\IncidentImpact;
use App\Enums\IncidentStatus;
use Database\Factories\IncidentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['title', 'impact', 'status', 'is_auto', 'is_public', 'started_at', 'resolved_at'])]
class Incident extends Model
{
    /** @use HasFactory<IncidentFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'impact' => IncidentImpact::class,
            'status' => IncidentStatus::class,
            'is_auto' => 'boolean',
            'is_public' => 'boolean',
            'started_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function updates(): HasMany
    {
        return $this->hasMany(IncidentUpdate::class)->latest()->latest('id');
    }

    public function monitors(): BelongsToMany
    {
        return $this->belongsToMany(Monitor::class);
    }

    public function scopeUnresolved(Builder $query): void
    {
        $query->where('status', '!=', IncidentStatus::Resolved->value);
    }

    public function scopePublic(Builder $query): void
    {
        $query->where('is_public', true);
    }

    public function isResolved(): bool
    {
        return $this->status === IncidentStatus::Resolved;
    }

    /** Add a timeline entry and sync the incident status. */
    public function addUpdate(IncidentStatus $status, string $message): IncidentUpdate
    {
        $update = $this->updates()->create([
            'status' => $status,
            'message' => $message,
        ]);

        $this->status = $status;
        $this->resolved_at = $status === IncidentStatus::Resolved ? ($this->resolved_at ?? now()) : null;
        $this->save();

        return $update;
    }
}
