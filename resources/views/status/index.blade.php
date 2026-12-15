<x-status.layout :title="__('status.page_title')">
    <div x-data="statusRefresher({{ $refreshSeconds }})">
        <div x-ref="content" data-status-content>
            <x-status.banner :overall="$overview->overall" :updated-at="$overview->updatedAt" />

            @if ($overview->activeIncidents->isNotEmpty())
                <x-status.section :title="__('status.active_incidents')" icon="alert-triangle" id="active-incidents">
                    <div class="space-y-3">
                        @foreach ($overview->activeIncidents as $incident)
                            <x-status.incident-card :incident="$incident" />
                        @endforeach
                    </div>
                </x-status.section>
            @endif

            @if ($overview->maintenances->isNotEmpty())
                <x-status.section :title="__('status.maintenances')" icon="tool" id="maintenances">
                    <div class="space-y-3">
                        @foreach ($overview->maintenances as $maintenance)
                            <x-status.maintenance-card :maintenance="$maintenance" />
                        @endforeach
                    </div>
                </x-status.section>
            @endif

            <x-status.section :title="__('status.services')" icon="server" id="services">
                @if ($overview->hasMonitors())
                    <div class="space-y-4">
                        @foreach ($overview->groups as $block)
                            <x-status.group :block="$block" />
                        @endforeach
                    </div>
                    <ul class="mt-3 flex flex-wrap items-center justify-end gap-x-4 gap-y-1 text-[11px] text-zinc-500 dark:text-zinc-400" aria-hidden="true">
                        @foreach (['up' => 'bg-up', 'degraded' => 'bg-degraded', 'down' => 'bg-down', 'empty' => 'bg-empty'] as $key => $class)
                            <li class="flex items-center gap-1.5"><span class="size-2.5 rounded-[2px] {{ $class }}"></span>{{ __('status.legend_'.$key) }}</li>
                        @endforeach
                    </ul>
                @else
                    <div class="card">
                        <x-empty-state icon="server-off" :title="__('status.no_services')" />
                    </div>
                @endif
            </x-status.section>

            @if ($overview->recentIncidents->isNotEmpty())
                <x-status.section :title="__('status.past_incidents')" icon="history" id="past-incidents">
                    <x-slot:action>
                        <a href="{{ route('status.incidents.index') }}" class="inline-flex items-center gap-1 text-xs font-medium text-accent hover:underline">
                            {{ __('status.view_history') }} <x-icon name="arrow-right" />
                        </a>
                    </x-slot:action>
                    <ol class="card divide-y divide-zinc-100 dark:divide-zinc-800">
                        @foreach ($overview->recentIncidents as $date => $incidents)
                            <li class="px-4 py-3.5 sm:px-5">
                                <h3 class="text-sm font-medium">
                                    <time datetime="{{ $date }}">{{ \Carbon\CarbonImmutable::parse($date)->translatedFormat('j F Y') }}</time>
                                </h3>
                                @foreach ($incidents as $incident)
                                    @include('status.partials.incident-line', ['incident' => $incident])
                                @endforeach
                            </li>
                        @endforeach
                    </ol>
                </x-status.section>
            @else
                <p class="mt-8 text-center text-xs">
                    <a href="{{ route('status.incidents.index') }}" class="inline-flex items-center gap-1 text-zinc-500 hover:text-accent hover:underline dark:text-zinc-400">
                        {{ __('status.incident_history') }} <x-icon name="arrow-right" />
                    </a>
                </p>
            @endif

            @if ($refreshSeconds > 0)
                <p class="mt-8 text-center text-xs text-zinc-400 dark:text-zinc-500">{{ __('status.auto_refresh', ['seconds' => $refreshSeconds]) }}</p>
            @endif
        </div>
    </div>
</x-status.layout>
