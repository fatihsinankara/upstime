{{-- Pill badge. color: up|degraded|down|maintenance|muted|accent --}}
@props(['color' => 'muted', 'icon' => null])
<span {{ $attributes->class([
    'inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium',
    'bg-up/10 text-up' => $color === 'up',
    'bg-degraded/10 text-degraded' => $color === 'degraded',
    'bg-down/10 text-down' => $color === 'down',
    'bg-maintenance/10 text-maintenance' => $color === 'maintenance',
    'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300' => $color === 'muted',
    'bg-accent/10 text-accent' => $color === 'accent',
]) }}>
    @if ($icon)<x-icon :name="$icon" class="text-sm" />@endif
    {{ $slot }}
</span>
