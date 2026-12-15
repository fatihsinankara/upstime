<?php

namespace App\Models;

use App\Enums\MonitorStatus;
use Database\Factories\GroupFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['name', 'slug', 'description', 'sort_order', 'is_visible', 'is_collapsed'])]
class Group extends Model
{
    /** @use HasFactory<GroupFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(function (Group $group) {
            if (blank($group->slug)) {
                $group->slug = Str::slug($group->name) ?: Str::random(8);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'is_visible' => 'boolean',
            'is_collapsed' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function monitors(): HasMany
    {
        return $this->hasMany(Monitor::class)->orderBy('sort_order')->orderBy('name');
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('name');
    }

    public function scopeVisible(Builder $query): void
    {
        $query->where('is_visible', true);
    }

    /** Worst status among the given (already loaded) monitors. */
    public function aggregateStatus(): MonitorStatus
    {
        return Monitor::worstStatus($this->monitors);
    }
}
