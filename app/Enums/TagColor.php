<?php

namespace App\Enums;

/**
 * Preset palette for monitor tags. classes() returns literal Tailwind classes
 * (kept here so Tailwind's scanner picks them up via @source app/Enums).
 */
enum TagColor: string
{
    case Gray = 'gray';
    case Red = 'red';
    case Orange = 'orange';
    case Amber = 'amber';
    case Green = 'green';
    case Teal = 'teal';
    case Sky = 'sky';
    case Indigo = 'indigo';
    case Violet = 'violet';
    case Pink = 'pink';

    public function label(): string
    {
        return __('common.tag_colors.'.$this->value);
    }

    /** Soft pill: tinted background, colored text and a subtle ring. */
    public function classes(): string
    {
        return match ($this) {
            self::Gray => 'bg-zinc-100 text-zinc-700 ring-zinc-500/20 dark:bg-zinc-800 dark:text-zinc-300 dark:ring-zinc-400/20',
            self::Red => 'bg-red-50 text-red-700 ring-red-600/20 dark:bg-red-500/10 dark:text-red-300 dark:ring-red-400/20',
            self::Orange => 'bg-orange-50 text-orange-700 ring-orange-600/20 dark:bg-orange-500/10 dark:text-orange-300 dark:ring-orange-400/20',
            self::Amber => 'bg-amber-50 text-amber-800 ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-400/20',
            self::Green => 'bg-green-50 text-green-700 ring-green-600/20 dark:bg-green-500/10 dark:text-green-300 dark:ring-green-400/20',
            self::Teal => 'bg-teal-50 text-teal-700 ring-teal-600/20 dark:bg-teal-500/10 dark:text-teal-300 dark:ring-teal-400/20',
            self::Sky => 'bg-sky-50 text-sky-700 ring-sky-600/20 dark:bg-sky-500/10 dark:text-sky-300 dark:ring-sky-400/20',
            self::Indigo => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20 dark:bg-indigo-500/10 dark:text-indigo-300 dark:ring-indigo-400/20',
            self::Violet => 'bg-violet-50 text-violet-700 ring-violet-600/20 dark:bg-violet-500/10 dark:text-violet-300 dark:ring-violet-400/20',
            self::Pink => 'bg-pink-50 text-pink-700 ring-pink-600/20 dark:bg-pink-500/10 dark:text-pink-300 dark:ring-pink-400/20',
        };
    }

    /** Solid swatch used in color pickers. */
    public function swatch(): string
    {
        return match ($this) {
            self::Gray => 'bg-zinc-500',
            self::Red => 'bg-red-500',
            self::Orange => 'bg-orange-500',
            self::Amber => 'bg-amber-500',
            self::Green => 'bg-green-500',
            self::Teal => 'bg-teal-500',
            self::Sky => 'bg-sky-500',
            self::Indigo => 'bg-indigo-500',
            self::Violet => 'bg-violet-500',
            self::Pink => 'bg-pink-500',
        };
    }
}
