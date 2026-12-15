{{-- One public monitor: name, status and uptime bars. --}}
@props(['row'])
@use('App\Services\StatusPage\Tone')
@php($monitor = $row->monitor)
<li {{ $attributes->class('px-4 py-4 sm:px-5') }}>
    <div class="flex items-center justify-between gap-3">
        <div class="flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1">
            <h4 class="min-w-0 text-sm font-medium">{{ $monitor->name }}</h4>
            @foreach ($monitor->tags as $tag)
                <x-tag :tag="$tag" />
            @endforeach
            @if ($monitor->description)
                <span x-data="{ tip: false }" class="relative inline-flex">
                    <button type="button" class="grid size-5 place-items-center rounded-full text-zinc-400 hover:text-zinc-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent/40 dark:hover:text-zinc-200"
                        aria-label="{{ __('status.more_info', ['name' => $monitor->name]) }}" aria-describedby="monitor-desc-{{ $monitor->id }}"
                        @mouseenter="tip = true" @mouseleave="tip = false" @focus="tip = true" @blur="tip = false" @click="tip = !tip" @keydown.escape="tip = false">
                        <x-icon name="info-circle" class="text-sm" />
                    </button>
                    <span id="monitor-desc-{{ $monitor->id }}" role="tooltip" x-cloak x-show="tip" x-transition.opacity.duration.100ms
                        class="absolute bottom-full left-0 z-20 mb-2 w-60 -translate-x-2 rounded-lg border border-zinc-200 bg-white p-2.5 text-xs font-normal text-zinc-700 shadow-lg shadow-zinc-900/5 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
                        {{ $monitor->description }}
                    </span>
                </span>
            @endif
        </div>
        <div class="flex shrink-0 items-center gap-2">
            <span @class(['text-xs font-medium', Tone::text($row->status->color())])>{{ $row->status->label() }}</span>
            <x-status-dot :status="$row->status" />
        </div>
    </div>
    <x-status.uptime-bars :row="$row" class="mt-3" />
</li>
