@php
    $isHeartbeat = $monitor->type === \App\Enums\MonitorType::Heartbeat;
    $heartbeatUrl = $isHeartbeat ? $monitor->heartbeatUrl() : null;
    $minutes = max(1, (int) round($monitor->interval_seconds / 60));
    $cron = $minutes >= 60 ? '0 * * * *' : '*/'.$minutes.' * * * *';
    $status = $monitor->publicStatus();
@endphp
<x-admin.layout :title="$monitor->name">
    <x-admin.page-header :title="$monitor->name" :back="route('admin.monitors.index')">
        <x-slot:actions>
            @unless ($isHeartbeat)
                <form method="POST" action="{{ route('admin.monitors.check', $monitor) }}">
                    @csrf
                    <button type="submit" class="btn-secondary"><x-icon name="refresh" /> {{ __('admin.monitors.check_now') }}</button>
                </form>
            @endunless
            <form method="POST" action="{{ route('admin.monitors.toggle', $monitor) }}">
                @csrf
                <button type="submit" class="btn-secondary">
                    <x-icon :name="$monitor->is_active ? 'player-pause' : 'player-play'" />
                    {{ $monitor->is_active ? __('admin.monitors.pause') : __('admin.monitors.resume') }}
                </button>
            </form>
            <a href="{{ route('admin.monitors.edit', $monitor) }}" class="btn-secondary"><x-icon name="pencil" /> {{ __('admin.common.edit') }}</a>
            <x-admin.delete-form :action="route('admin.monitors.destroy', $monitor)" :confirm="__('admin.monitors.confirm_delete', ['name' => $monitor->name])" class="border border-down/30" />
        </x-slot:actions>
    </x-admin.page-header>

    {{-- Summary --}}
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="card p-4">
            <p class="text-sm text-zinc-500">{{ __('admin.monitors.current_status') }}</p>
            <p class="mt-2 flex items-center gap-2 text-lg font-semibold"><x-status-dot :status="$status" /> {{ $status->label() }}</p>
            <p class="mt-1 truncate text-xs text-zinc-500" title="{{ $monitor->last_message }}">{{ $monitor->last_message ?: '—' }}</p>
        </div>
        <div class="card p-4">
            <p class="text-sm text-zinc-500">{{ __('admin.monitors.response') }}</p>
            <p class="mt-2 text-lg font-semibold tabular-nums">{{ $monitor->last_response_time !== null ? $monitor->last_response_time.' ms' : '—' }}</p>
            <p class="mt-1 text-xs text-zinc-500">{{ $monitor->last_checked_at?->diffForHumans() ?? __('admin.monitors.never_checked') }}</p>
        </div>
        <div class="card p-4 sm:col-span-2">
            <p class="text-sm text-zinc-500">{{ __('admin.monitors.uptime') }}</p>
            <div class="mt-2 grid grid-cols-3 gap-2">
                @foreach (['24h' => __('admin.monitors.uptime_24h'), '7d' => __('admin.monitors.uptime_7d'), '30d' => __('admin.monitors.uptime_30d')] as $key => $label)
                    <div>
                        <p class="text-lg font-semibold tabular-nums">{{ $uptime[$key] !== null ? number_format($uptime[$key], 2).'%' : '—' }}</p>
                        <p class="text-xs text-zinc-500">{{ $label }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Heartbeat URL --}}
    @if ($isHeartbeat && $heartbeatUrl)
        <section class="card mt-6 p-5" x-data="{ copied: false, url: @js($heartbeatUrl) }">
            <h2 class="text-sm font-semibold">{{ __('admin.monitors.heartbeat_url') }}</h2>
            <p class="mt-1 text-sm text-zinc-500">{{ __('admin.monitors.heartbeat_help', ['interval' => $monitor->interval_seconds, 'grace' => $monitor->heartbeat_grace]) }}</p>
            <div class="mt-3 flex gap-2">
                <input type="text" readonly :value="url" class="input font-mono text-xs" onclick="this.select()">
                <button type="button" class="btn-secondary shrink-0"
                    @click="navigator.clipboard.writeText(url).then(() => { copied = true; setTimeout(() => copied = false, 2000) })">
                    <x-icon name="copy" /> <span x-text="copied ? @js(__('admin.common.copied')) : @js(__('admin.common.copy'))"></span>
                </button>
            </div>
            <div class="mt-4 grid gap-3 lg:grid-cols-2">
                <div>
                    <p class="mb-1 text-xs font-medium text-zinc-500">curl</p>
                    <pre class="overflow-x-auto rounded-lg bg-zinc-100 p-3 text-xs dark:bg-zinc-800"><code>curl -fsS --retry 3 {{ $heartbeatUrl }}</code></pre>
                </div>
                <div>
                    <p class="mb-1 text-xs font-medium text-zinc-500">cron</p>
                    <pre class="overflow-x-auto rounded-lg bg-zinc-100 p-3 text-xs dark:bg-zinc-800"><code>{{ $cron }} curl -fsS --retry 3 {{ $heartbeatUrl }} &gt; /dev/null</code></pre>
                </div>
            </div>
            <p class="mt-3 text-xs text-zinc-500">
                {{ __('admin.monitors.last_heartbeat') }}: {{ $monitor->last_heartbeat_at?->diffForHumans() ?? __('admin.monitors.never') }}
            </p>
        </section>
    @endif

    {{-- Details --}}
    <section class="card mt-6 p-5">
        <h2 class="mb-3 text-sm font-semibold">{{ __('admin.monitors.details') }}</h2>
        <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2 lg:grid-cols-3">
            <div><dt class="text-xs text-zinc-500">{{ __('admin.monitors.type') }}</dt><dd class="mt-0.5 flex items-center gap-1.5"><x-icon :name="$monitor->type->icon()" /> {{ $monitor->type->label() }}</dd></div>
            @if ($monitor->target)
                <div class="min-w-0"><dt class="text-xs text-zinc-500">{{ __('admin.monitors.target') }}</dt><dd class="mt-0.5 truncate">{{ $monitor->target }}{{ $monitor->port ? ':'.$monitor->port : '' }}</dd></div>
            @endif
            <div><dt class="text-xs text-zinc-500">{{ __('admin.monitors.group') }}</dt><dd class="mt-0.5">{{ $monitor->group?->name ?? '—' }}</dd></div>
            @if ($monitor->tags->isNotEmpty())
                <div><dt class="text-xs text-zinc-500">{{ __('admin.monitors.tags') }}</dt><dd class="mt-0.5 flex flex-wrap gap-1">@foreach ($monitor->tags as $tag)<x-tag :tag="$tag" />@endforeach</dd></div>
            @endif
            <div><dt class="text-xs text-zinc-500">{{ __('admin.monitors.interval') }}</dt><dd class="mt-0.5">{{ $monitor->interval_seconds }} s</dd></div>
            @unless ($isHeartbeat)
                <div><dt class="text-xs text-zinc-500">{{ __('admin.monitors.timeout') }}</dt><dd class="mt-0.5">{{ $monitor->timeout }} s</dd></div>
                <div><dt class="text-xs text-zinc-500">{{ __('admin.monitors.retries') }}</dt><dd class="mt-0.5">{{ $monitor->retries }}</dd></div>
            @endunless
            @if ($monitor->ssl_expires_at)
                <div><dt class="text-xs text-zinc-500">{{ __('admin.monitors.ssl_expires') }}</dt><dd class="mt-0.5">{{ $monitor->ssl_expires_at->isoFormat('LL') }}</dd></div>
            @endif
            <div><dt class="text-xs text-zinc-500">{{ __('admin.monitors.is_public') }}</dt><dd class="mt-0.5">{{ $monitor->is_public ? __('admin.common.yes') : __('admin.common.no') }}</dd></div>
            <div><dt class="text-xs text-zinc-500">{{ __('admin.monitors.notify') }}</dt><dd class="mt-0.5">{{ $monitor->notify ? __('admin.common.yes') : __('admin.common.no') }}</dd></div>
        </dl>
        @if ($monitor->description)<p class="mt-4 border-t border-zinc-100 pt-3 text-sm text-zinc-600 dark:border-zinc-800 dark:text-zinc-400">{{ $monitor->description }}</p>@endif
    </section>

    {{-- Response time --}}
    @unless ($isHeartbeat)
        <section class="card mt-6 p-5">
            <h2 class="mb-3 text-sm font-semibold">{{ __('admin.monitors.response_time') }}</h2>
            <x-admin.sparkline :values="$series" />
        </section>
    @endunless

    {{-- Recent checks --}}
    <section class="card mt-6 overflow-hidden">
        <h2 class="border-b border-zinc-200 px-5 py-3 text-sm font-semibold dark:border-zinc-800">{{ __('admin.monitors.recent_checks') }}</h2>
        @if ($checks->isEmpty())
            <x-empty-state icon="clock" :title="__('admin.monitors.no_checks')" :description="__('admin.monitors.no_checks_text')" class="py-10" />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-zinc-200 text-left text-xs font-medium uppercase tracking-wide text-zinc-500 dark:border-zinc-800">
                            <th class="px-5 py-2.5">{{ __('admin.monitors.status') }}</th>
                            <th class="px-3 py-2.5">{{ __('admin.monitors.checked_at') }}</th>
                            <th class="px-3 py-2.5 text-right">{{ __('admin.monitors.response') }}</th>
                            <th class="hidden px-3 py-2.5 text-right sm:table-cell">{{ __('admin.monitors.code') }}</th>
                            <th class="hidden px-5 py-2.5 md:table-cell">{{ __('admin.monitors.message') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800/60">
                        @foreach ($checks as $check)
                            <tr>
                                <td class="px-5 py-2.5"><span class="inline-flex items-center gap-2"><x-status-dot :status="$check->status" /> {{ $check->status->label() }}</span></td>
                                <td class="whitespace-nowrap px-3 py-2.5 text-zinc-500" title="{{ $check->checked_at->toDateTimeString() }}">{{ $check->checked_at->diffForHumans() }}</td>
                                <td class="px-3 py-2.5 text-right tabular-nums">{{ $check->response_time_ms !== null ? $check->response_time_ms.' ms' : '—' }}</td>
                                <td class="hidden px-3 py-2.5 text-right tabular-nums sm:table-cell">{{ $check->status_code ?? '—' }}</td>
                                <td class="hidden max-w-xs truncate px-5 py-2.5 text-zinc-500 md:table-cell" title="{{ $check->message }}">{{ $check->message ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-800">{{ $checks->links() }}</div>
        @endif
    </section>
</x-admin.layout>
