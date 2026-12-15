<?php

namespace App\Services\StatusPage;

/**
 * Maps a status color token (up|degraded|down|maintenance|muted|empty) to full
 * Tailwind class names, so the class strings exist literally for the Tailwind scanner.
 */
class Tone
{
    public static function bg(string $color): string
    {
        return match ($color) {
            'up' => 'bg-up',
            'degraded' => 'bg-degraded',
            'down' => 'bg-down',
            'maintenance' => 'bg-maintenance',
            'empty' => 'bg-empty',
            default => 'bg-muted',
        };
    }

    public static function text(string $color): string
    {
        return match ($color) {
            'up' => 'text-up',
            'degraded' => 'text-degraded',
            'down' => 'text-down',
            'maintenance' => 'text-maintenance',
            default => 'text-zinc-500 dark:text-zinc-400',
        };
    }

    /** Soft tinted surface: banners and cards. */
    public static function surface(string $color): string
    {
        return match ($color) {
            'up' => 'border-up/25 bg-up/[0.06] dark:bg-up/10',
            'degraded' => 'border-degraded/30 bg-degraded/[0.07] dark:bg-degraded/10',
            'down' => 'border-down/25 bg-down/[0.06] dark:bg-down/10',
            'maintenance' => 'border-maintenance/25 bg-maintenance/[0.06] dark:bg-maintenance/10',
            default => 'border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900',
        };
    }

    /** Left accent stripe for cards. */
    public static function stripe(string $color): string
    {
        return match ($color) {
            'up' => 'before:bg-up',
            'degraded' => 'before:bg-degraded',
            'down' => 'before:bg-down',
            'maintenance' => 'before:bg-maintenance',
            default => 'before:bg-muted',
        };
    }
}
