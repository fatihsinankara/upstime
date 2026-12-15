@props(['label', 'value', 'icon', 'color' => 'muted'])
<div class="card p-4">
    <div class="flex items-center justify-between">
        <span class="text-sm text-zinc-500">{{ $label }}</span>
        <span @class([
            'grid size-8 place-items-center rounded-lg',
            'bg-up/10 text-up' => $color === 'up',
            'bg-down/10 text-down' => $color === 'down',
            'bg-maintenance/10 text-maintenance' => $color === 'maintenance',
            'bg-degraded/10 text-degraded' => $color === 'degraded',
            'bg-zinc-100 text-zinc-500 dark:bg-zinc-800' => $color === 'muted',
        ])><x-icon :name="$icon" class="text-lg" /></span>
    </div>
    <p class="mt-2 text-2xl font-semibold tabular-nums">{{ $value }}</p>
</div>
