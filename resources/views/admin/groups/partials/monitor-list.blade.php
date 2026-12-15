{{-- Sortable list of monitors (inside a group, or ungrouped). --}}
@if ($monitors->isEmpty())
    <p class="px-4 py-3 text-xs text-zinc-500">{{ __('admin.groups.no_monitors') }}</p>
@else
    <div x-data="sortable(@js(route('admin.reorder', 'monitors')))" class="relative">
        <div class="pointer-events-none absolute top-1 right-3 z-10"><x-admin.sortable.status /></div>
        <ul x-ref="list">
            @foreach ($monitors as $monitor)
                <li data-sortable-id="{{ $monitor->id }}" class="flex items-center gap-2 border-b border-zinc-100 bg-white py-2 pr-3 pl-2 last:border-0 sm:pl-6 dark:border-zinc-800/60 dark:bg-zinc-900">
                    @if ($monitors->count() > 1)<x-admin.sortable.handle class="size-6" />@else<span class="size-6 shrink-0"></span>@endif
                    <x-status-dot :status="$monitor->is_active ? $monitor->status : \App\Enums\MonitorStatus::Paused" size="size-2" />
                    <a href="{{ route('admin.monitors.show', $monitor) }}" class="min-w-0 truncate text-sm hover:underline">{{ $monitor->name }}</a>
                    <span class="flex min-w-0 flex-wrap items-center gap-1">
                        @foreach ($monitor->tags as $tag)<x-tag :tag="$tag" />@endforeach
                    </span>
                    <span class="ml-auto hidden shrink-0 items-center gap-1 text-xs text-zinc-400 sm:inline-flex">
                        <x-icon :name="$monitor->type->icon()" /> {{ $monitor->type->label() }}
                    </span>
                    @unless ($monitor->is_public)<x-icon name="eye-off" class="shrink-0 text-zinc-400" title="{{ __('admin.groups.hidden') }}" />@endunless
                </li>
            @endforeach
        </ul>
    </div>
@endif
