{{-- Daily uptime bars (oldest -> today) with hover / keyboard tooltip. Mobile shows the last 30 days. --}}
@props(['row'])
@use('App\Services\StatusPage\Format')
@use('App\Services\StatusPage\Tone')
@php
    $count = count($row->days);
    $mobileDays = min(30, $count);
    $uptime = $row->uptime === null ? __('status.no_data') : __('status.uptime_over', ['percent' => Format::percent($row->uptime), 'days' => $count]);
    $tipId = 'uptime-tip-'.$row->monitor->id;
@endphp
<div x-data="uptimeStrip(@js($row->tooltips()))" {{ $attributes }}>
    <div class="relative" @mouseleave="hide()">
        <div x-ref="bars" tabindex="0" role="group"
            aria-label="{{ __('status.history_hint', ['name' => $row->monitor->name, 'uptime' => $uptime]) }}"
            aria-describedby="{{ $tipId }}"
            class="flex h-8 items-stretch gap-[2px] rounded-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-accent/40 focus-visible:ring-offset-2 focus-visible:ring-offset-white dark:focus-visible:ring-offset-zinc-900"
            @mousemove="hover($event)" @focus="edge(true)" @blur="hide()"
            @keydown.left.prevent="step(-1)" @keydown.right.prevent="step(1)"
            @keydown.home.prevent="edge(false)" @keydown.end.prevent="edge(true)" @keydown.escape="hide()">
            @foreach ($row->days as $i => $day)
                <div data-day="{{ $i }}" @class([
                    'min-w-0 flex-1 rounded-[2px] transition-opacity duration-100',
                    Tone::bg($day->color()),
                    'hidden sm:block' => $i < $count - $mobileDays,
                ]) x-bind:class="active !== null && active !== {{ $i }} && 'opacity-50'"></div>
            @endforeach
        </div>

        <div id="{{ $tipId }}" role="tooltip" aria-live="polite" x-cloak x-show="tip" x-transition.opacity.duration.100ms x-bind:style="tipStyle"
            class="pointer-events-none absolute bottom-full z-20 mb-2 rounded-lg border border-zinc-200 bg-white p-3 text-xs shadow-lg shadow-zinc-900/5 dark:border-zinc-700 dark:bg-zinc-800">
            <template x-if="tip">
                <div>
                    <p class="font-semibold text-zinc-900 dark:text-zinc-100" x-text="tip.date"></p>
                    <p class="mt-1.5 flex items-center gap-1.5 text-zinc-700 dark:text-zinc-300">
                        <span class="size-2 shrink-0 rounded-full" x-bind:class="tip.dot"></span>
                        <span><span class="font-medium" x-text="tip.uptime"></span> <span class="text-zinc-500 dark:text-zinc-400">{{ __('status.uptime') }}</span></span>
                    </p>
                    <p class="mt-1 text-zinc-500 dark:text-zinc-400" x-show="tip.downtime" x-text="tip.downtime"></p>
                    <template x-if="tip.incidents.length">
                        <ul class="mt-2 space-y-1 border-t border-zinc-100 pt-2 dark:border-zinc-700">
                            <template x-for="title in tip.incidents">
                                <li class="flex items-start gap-1.5 text-zinc-700 dark:text-zinc-300">
                                    <x-icon name="alert-triangle" class="mt-0.5 text-degraded" />
                                    <span x-text="title"></span>
                                </li>
                            </template>
                        </ul>
                    </template>
                </div>
            </template>
        </div>
    </div>

    <div class="mt-1.5 flex items-center justify-between gap-2 text-[11px] text-zinc-500 dark:text-zinc-400">
        <span class="sm:hidden">{{ __('status.days_ago', ['days' => $mobileDays]) }}</span>
        <span class="hidden sm:inline">{{ __('status.days_ago', ['days' => $count]) }}</span>
        <span class="h-px flex-1 bg-zinc-200 dark:bg-zinc-800" aria-hidden="true"></span>
        <span class="font-medium text-zinc-600 dark:text-zinc-300">{{ $row->uptime === null ? __('status.no_data') : Format::percent($row->uptime).' '.__('status.uptime') }}</span>
        <span class="h-px flex-1 bg-zinc-200 dark:bg-zinc-800" aria-hidden="true"></span>
        <span>{{ __('status.today') }}</span>
    </div>
</div>
