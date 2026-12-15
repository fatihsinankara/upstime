<x-admin.layout :title="__('admin.nav.monitors')">
    <x-admin.page-header :title="__('admin.nav.monitors')" :description="__('admin.monitors.subtitle')">
        <x-slot:actions>
            <a href="{{ route('admin.monitors.create') }}" class="btn-primary"><x-icon name="plus" /> {{ __('admin.monitors.add') }}</a>
        </x-slot:actions>
    </x-admin.page-header>

    <form method="GET" action="{{ route('admin.monitors.index') }}" class="mb-4 grid gap-2 sm:grid-cols-[1fr_auto_auto_auto_auto]">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('admin.monitors.search') }}" class="input">
        <select name="group" class="input sm:w-44" onchange="this.form.submit()">
            <option value="">{{ __('admin.monitors.all_groups') }}</option>
            <option value="none" @selected(request('group') === 'none')>{{ __('admin.monitors.no_group') }}</option>
            @foreach ($groups as $group)
                <option value="{{ $group->id }}" @selected((string) request('group') === (string) $group->id)>{{ $group->name }}</option>
            @endforeach
        </select>
        <select name="tag" class="input sm:w-40" onchange="this.form.submit()">
            <option value="">{{ __('admin.monitors.all_tags') }}</option>
            @foreach ($tags as $tag)
                <option value="{{ $tag->id }}" @selected((string) request('tag') === (string) $tag->id)>{{ $tag->name }}</option>
            @endforeach
        </select>
        <select name="status" class="input sm:w-44" onchange="this.form.submit()">
            <option value="">{{ __('admin.monitors.all_statuses') }}</option>
            @foreach (\App\Enums\MonitorStatus::cases() as $status)
                <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        <div class="flex gap-2">
            <button type="submit" class="btn-secondary flex-1"><x-icon name="search" /> {{ __('admin.common.filter') }}</button>
            @if ($filtered)
                <a href="{{ route('admin.monitors.index') }}" class="btn-ghost" title="{{ __('admin.common.reset') }}"><x-icon name="x" /></a>
            @endif
        </div>
    </form>

    <div class="card overflow-hidden">
        @if ($monitors->isEmpty())
            @if ($filtered)
                <x-empty-state icon="search" :title="__('admin.monitors.no_results')" :description="__('admin.monitors.no_results_text')">
                    <a href="{{ route('admin.monitors.index') }}" class="btn-secondary">{{ __('admin.common.reset') }}</a>
                </x-empty-state>
            @else
                <x-empty-state icon="activity" :title="__('admin.monitors.empty_title')" :description="__('admin.monitors.empty_text')">
                    <a href="{{ route('admin.monitors.create') }}" class="btn-primary"><x-icon name="plus" /> {{ __('admin.monitors.add') }}</a>
                </x-empty-state>
            @endif
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-zinc-200 text-left text-xs font-medium uppercase tracking-wide text-zinc-500 dark:border-zinc-800">
                            <th class="w-10 py-3 pl-4"></th>
                            <th class="px-3 py-3">{{ __('admin.monitors.name') }}</th>
                            <th class="hidden px-3 py-3 md:table-cell">{{ __('admin.monitors.group') }}</th>
                            <th class="hidden px-3 py-3 lg:table-cell">{{ __('admin.monitors.type') }}</th>
                            <th class="hidden px-3 py-3 text-right sm:table-cell">{{ __('admin.monitors.response') }}</th>
                            <th class="hidden px-3 py-3 lg:table-cell">{{ __('admin.monitors.last_checked') }}</th>
                            <th class="py-3 pr-4 text-right">{{ __('admin.common.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800/60">
                        @foreach ($monitors as $monitor)
                            <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/40">
                                <td class="py-3 pl-4"><x-status-dot :status="$monitor->publicStatus()" /></td>
                                <td class="max-w-xs px-3 py-3">
                                    <a href="{{ route('admin.monitors.show', $monitor) }}" class="block truncate font-medium hover:underline">{{ $monitor->name }}</a>
                                    @if ($monitor->tags->isNotEmpty())
                                        <span class="mt-1 flex flex-wrap gap-1">@foreach ($monitor->tags as $tag)<x-tag :tag="$tag" />@endforeach</span>
                                    @endif
                                    <span class="block truncate text-xs text-zinc-500">{{ $monitor->target ?: $monitor->type->label() }}{{ $monitor->port ? ':'.$monitor->port : '' }}</span>
                                </td>
                                <td class="hidden px-3 py-3 text-zinc-600 md:table-cell dark:text-zinc-400">{{ $monitor->group?->name ?? '—' }}</td>
                                <td class="hidden px-3 py-3 lg:table-cell">
                                    <span class="inline-flex items-center gap-1.5 text-zinc-600 dark:text-zinc-400"><x-icon :name="$monitor->type->icon()" class="text-base" /> {{ $monitor->type->label() }}</span>
                                </td>
                                <td class="hidden px-3 py-3 text-right tabular-nums text-zinc-600 sm:table-cell dark:text-zinc-400">{{ $monitor->last_response_time !== null ? $monitor->last_response_time.' ms' : '—' }}</td>
                                <td class="hidden whitespace-nowrap px-3 py-3 text-zinc-500 lg:table-cell">{{ $monitor->last_checked_at?->diffForHumans() ?? '—' }}</td>
                                <td class="py-3 pr-4">
                                    <div class="flex items-center justify-end gap-0.5">
                                        <form method="POST" action="{{ route('admin.monitors.toggle', $monitor) }}">
                                            @csrf
                                            <button type="submit" class="btn-ghost px-2" title="{{ $monitor->is_active ? __('admin.monitors.pause') : __('admin.monitors.resume') }}" aria-label="{{ $monitor->is_active ? __('admin.monitors.pause') : __('admin.monitors.resume') }}">
                                                <x-icon :name="$monitor->is_active ? 'player-pause' : 'player-play'" class="text-base" />
                                            </button>
                                        </form>
                                        <a href="{{ route('admin.monitors.edit', $monitor) }}" class="btn-ghost px-2" title="{{ __('admin.common.edit') }}" aria-label="{{ __('admin.common.edit') }}"><x-icon name="pencil" class="text-base" /></a>
                                        <x-admin.delete-form :action="route('admin.monitors.destroy', $monitor)" :confirm="__('admin.monitors.confirm_delete', ['name' => $monitor->name])" icon-only class="px-2" />
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="mt-4">{{ $monitors->links() }}</div>
</x-admin.layout>
