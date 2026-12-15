{{-- Upcoming / in-progress maintenance card. --}}
@props(['maintenance'])
@use('App\Services\StatusPage\Format')
@php
    $status = $maintenance->status();
    $inProgress = $status === \App\Enums\MaintenanceStatus::InProgress;
@endphp
<article {{ $attributes->class(['relative overflow-hidden rounded-xl border p-5 pl-6 before:absolute before:inset-y-0 before:left-0 before:w-1',
    $inProgress ? 'border-maintenance/25 bg-maintenance/[0.06] before:bg-maintenance dark:bg-maintenance/10' : 'border-zinc-200 bg-white before:bg-maintenance/50 dark:border-zinc-800 dark:bg-zinc-900']) }}>
    <div class="flex flex-wrap items-center gap-2">
        <x-badge :color="$status->color()" icon="tool">{{ $status->label() }}</x-badge>
        <span class="text-xs text-zinc-500 dark:text-zinc-400">
            @if ($inProgress)
                {{ __('status.in_progress_until', ['time' => Format::dateTime($maintenance->ends_at)]) }}
            @else
                {{ __('status.starts_in', ['time' => $maintenance->starts_at->diffForHumans()]) }}
            @endif
        </span>
    </div>
    <h3 class="mt-2 font-semibold">
        <a href="{{ route('status.maintenances.show', $maintenance) }}" class="hover:underline focus:outline-none focus-visible:underline">{{ $maintenance->title }}</a>
    </h3>
    <p class="mt-1 flex items-center gap-1.5 text-sm text-zinc-600 dark:text-zinc-400">
        <x-icon name="calendar-event" class="text-zinc-400" />
        <time datetime="{{ $maintenance->starts_at->toIso8601String() }}">{{ Format::window($maintenance->starts_at, $maintenance->ends_at) }}</time>
    </p>
    @if ($maintenance->description)
        <p class="mt-2 line-clamp-2 text-sm text-zinc-600 dark:text-zinc-400">{{ $maintenance->description }}</p>
    @endif
    <x-status.affected :monitors="$maintenance->monitors" class="mt-3" />
</article>
