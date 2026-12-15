<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

#[Fillable(['key', 'value'])]
class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    public const CACHE_KEY = 'upstime.settings';

    /** Defaults for every known setting. */
    public static function defaults(): array
    {
        return [
            'site_name' => config('app.name', 'Ups!time'),
            'site_description' => null,
            'logo_url' => null,
            'accent_color' => '#4f46e5',
            'footer_text' => null,
            'default_locale' => config('app.locale', 'tr'),
            'support_url' => null,
        ];
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return static::allCached()[$key] ?? $default ?? (static::defaults()[$key] ?? null);
    }

    public static function set(string|array $key, mixed $value = null): void
    {
        $values = is_array($key) ? $key : [$key => $value];

        foreach ($values as $k => $v) {
            static::updateOrCreate(['key' => $k], ['value' => $v]);
        }

        Cache::forget(self::CACHE_KEY);
    }

    /** @return array<string, mixed> */
    public static function allCached(): array
    {
        try {
            return Cache::rememberForever(self::CACHE_KEY, function () {
                if (! Schema::hasTable('settings')) {
                    return [];
                }

                return static::query()->pluck('value', 'key')->filter(fn ($v) => $v !== null && $v !== '')->all();
            });
        } catch (Throwable) {
            return [];
        }
    }
}
