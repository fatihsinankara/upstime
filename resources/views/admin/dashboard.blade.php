<x-admin.layout :title="__('admin.nav.dashboard')">
    <x-admin.page-header :title="__('admin.nav.dashboard')" :description="__('admin.dashboard.subtitle')">
        <x-slot:actions>
            <a href="{{ route('admin.monitors.create') }}" class="btn-primary"><x-icon name="plus" /> {{ __('admin.monitors.add') }}</a>
        </x-slot:actions>
    </x-admin.page-header>

    @if ($stats['total'] === 0)
        <div class="card">
            <x-empty-state icon="activity" :title="__('admin.dashboard.empty_title')" :description="__('admin.dashboard.empty_text')">
                <a href="{{ route('admin.monitors.create') }}" class="btn-primary"><x-icon name="plus" /> {{ __('admin.monitors.add') }}</a>
            </x-empty-state>
        </div>
    @else
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <x-admin.stat-card :label="__('admin.dashboard.total')" :value="$stats['total']" icon="activity" />
            <x-admin.stat-card :label="__('admin.dashboard.up')" :value="$stats['up']" icon="circle-check" color="up" />
            <x-admin.stat-card :label="__('admin.dashboard.down')" :value="$stats['down'] + $stats['degraded']" icon="circle-x" :color="$stats['down'] + $stats['degraded'] > 0 ? 'down' : 'muted'" />
            <x-admin.stat-card :label="__('admin.dashboard.maintenance')" :value="$stats['maintenance']" icon="tool" color="maintenance" />
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-2">
            {{-- Problems --}}
            <section class="card">
                <header class="flex items-center justify-between border-b border-zinc-200 px-4 py-3 dark:border-zinc-800">
                    <h2 class="text-sm font-semibold">{{ __('admin.dashboard.problems') }}</h2>
                    <a href="{{ route('admin.monitors.index') }}" class="text-xs text-accent hover:underline">{{ __('admin.common.view_all') }}</a>
                </header>
                @forelse ($problems as $monitor)
                    <a href="{{ route('admin.monitors.show', $monitor) }}" class="flex items-center gap-3 border-b border-zinc-100 px-4 py-3 last:border-0 hover:bg-zinc-50 dark:border-zinc-800/60 dark:hover:bg-zinc-800/40">
                        <x-status-dot :status="$monitor->status" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium">{{ $monitor->name }}</p>
                            <p class="truncate text-xs text-zinc-500">{{ $monitor->last_message ?: $monitor->status->label() }}</p>
                        </div>
                        <span class="shrink-0 text-xs text-zinc-500">{{ $monitor->last_status_change_at?->diffForHumans(short: true) }}</span>
                    </a>
                @empty
                    <x-empty-state icon="circle-check" :title="__('admin.dashboard.all_good')" :description="__('admin.dashboard.all_good_text')" class="py-10" />
                @endforelse
            </section>

            {{-- Incidents --}}
            <section class="card">
                <header class="flex items-center justify-between border-b border-zinc-200 px-4 py-3 dark:border-zinc-800">
                    <h2 class="text-sm font-semibold">{{ __('admin.dashboard.incidents') }}</h2>
                    <a href="{{ route('admin.incidents.create') }}" class="text-xs text-accent hover:underline">{{ __('admin.incidents.add') }}</a>
                </header>
                @forelse ($incidents as $incident)
                    <a href="{{ route('admin.incidents.show', $incident) }}" class="flex items-center gap-3 border-b border-zinc-100 px-4 py-3 last:border-0 hover:bg-zinc-50 dark:border-zinc-800/60 dark:hover:bg-zinc-800/40">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium">{{ $incident->title }}</p>
                            <p class="text-xs text-zinc-500">{{ $incident->started_at->diffForHumans() }}</p>
                        </div>
                        <x-badge :color="$incident->status->color()" :icon="$incident->status->icon()">{{ $incident->status->label() }}</x-badge>
                    </a>
                @empty
                    <x-empty-state icon="shield-check" :title="__('admin.dashboard.no_incidents')" class="py-10" />
                @endforelse
            </section>

            {{-- Maintenances --}}
            <section class="card">
                <header class="flex items-center justify-between border-b border-zinc-200 px-4 py-3 dark:border-zinc-800">
                    <h2 class="text-sm font-semibold">{{ __('admin.dashboard.maintenances') }}</h2>
                    <a href="{{ route('admin.maintenances.create') }}" class="text-xs text-accent hover:underline">{{ __('admin.maintenances.add') }}</a>
                </header>
                @forelse ($maintenances as $maintenance)
                    <a href="{{ route('admin.maintenances.edit', $maintenance) }}" class="flex items-center gap-3 border-b border-zinc-100 px-4 py-3 last:border-0 hover:bg-zinc-50 dark:border-zinc-800/60 dark:hover:bg-zinc-800/40">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium">{{ $maintenance->title }}</p>
                            <p class="text-xs text-zinc-500">{{ $maintenance->starts_at->isoFormat('lll') }} → {{ $maintenance->ends_at->isoFormat('lll') }}</p>
                        </div>
                        <x-badge :color="$maintenance->status()->color()">{{ $maintenance->status()->label() }}</x-badge>
                    </a>
                @empty
                    <x-empty-state icon="calendar-event" :title="__('admin.dashboard.no_maintenances')" class="py-10" />
                @endforelse
            </section>

            {{-- Recent checks --}}
            <section class="card">
                <header class="border-b border-zinc-200 px-4 py-3 dark:border-zinc-800">
                    <h2 class="text-sm font-semibold">{{ __('admin.dashboard.recent_checks') }}</h2>
                </header>
                @forelse ($checks as $check)
                    <div class="flex items-center gap-3 border-b border-zinc-100 px-4 py-2.5 last:border-0 dark:border-zinc-800/60">
                        <x-status-dot :status="$check->status" />
                        <a href="{{ route('admin.monitors.show', $check->monitor_id) }}" class="min-w-0 flex-1 truncate text-sm hover:underline">{{ $check->monitor?->name }}</a>
                        <span class="shrink-0 text-xs tabular-nums text-zinc-500">{{ $check->response_time_ms !== null ? $check->response_time_ms.' ms' : '—' }}</span>
                        <span class="hidden w-20 shrink-0 text-right text-xs text-zinc-400 sm:block">{{ $check->checked_at->diffForHumans(short: true) }}</span>
                    </div>
                @empty
                    <x-empty-state icon="clock" :title="__('admin.dashboard.no_checks')" :description="__('admin.dashboard.no_checks_text')" class="py-10" />
                @endforelse
            </section>
        </div>
    @endif
</x-admin.layout>
