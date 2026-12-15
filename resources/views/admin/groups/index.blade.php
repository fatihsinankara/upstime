{{--
    Groups double as the "page structure" screen: drag groups to order them on the status page,
    and drag monitors inside each group to order them within it.
--}}
<x-admin.layout :title="__('admin.nav.groups')">
    <x-admin.page-header :title="__('admin.nav.groups')" :description="__('admin.groups.subtitle')">
        <x-slot:actions>
            <a href="{{ route('admin.groups.create') }}" class="btn-primary"><x-icon name="plus" /> {{ __('admin.groups.add') }}</a>
        </x-slot:actions>
    </x-admin.page-header>

    @if ($groups->isEmpty())
        <div class="card">
            <x-empty-state icon="folders" :title="__('admin.groups.empty_title')" :description="__('admin.groups.empty_text')">
                <a href="{{ route('admin.groups.create') }}" class="btn-primary"><x-icon name="plus" /> {{ __('admin.groups.add') }}</a>
            </x-empty-state>
        </div>
    @else
        <div x-data="sortable(@js(route('admin.reorder', 'groups')))">
            <div class="mb-3 flex min-h-5 items-center justify-between gap-3 text-xs text-zinc-500">
                <p>{{ __('admin.groups.order_hint') }}</p>
                <x-admin.sortable.status />
            </div>

            <div x-ref="list" class="space-y-3">
                @foreach ($groups as $group)
                    <section data-sortable-id="{{ $group->id }}" class="card overflow-hidden">
                        <header class="flex items-center gap-2 border-b border-zinc-100 bg-zinc-50/60 px-2 py-2.5 sm:px-3 dark:border-zinc-800/60 dark:bg-zinc-900/60">
                            @if ($groups->count() > 1)<x-admin.sortable.handle />@endif
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('admin.groups.edit', $group) }}" class="block truncate font-medium hover:underline">{{ $group->name }}</a>
                                <p class="truncate text-xs text-zinc-500">{{ trans_choice('admin.groups.monitors_count', $group->monitors_count, ['count' => $group->monitors_count]) }}@if ($group->description) · {{ $group->description }}@endif</p>
                            </div>
                            @unless ($group->is_visible)<x-badge icon="eye-off">{{ __('admin.groups.hidden') }}</x-badge>@endunless
                            @if ($group->is_collapsed)<span class="hidden sm:inline-flex"><x-badge icon="chevrons-down-up">{{ __('admin.groups.collapsed') }}</x-badge></span>@endif
                            <div class="flex items-center">
                                <a href="{{ route('admin.groups.edit', $group) }}" class="btn-ghost px-2" title="{{ __('admin.common.edit') }}" aria-label="{{ __('admin.common.edit') }}"><x-icon name="pencil" class="text-base" /></a>
                                <x-admin.delete-form :action="route('admin.groups.destroy', $group)" :confirm="__('admin.groups.confirm_delete', ['name' => $group->name])" icon-only class="px-2" />
                            </div>
                        </header>

                        @include('admin.groups.partials.monitor-list', ['monitors' => $group->monitors])
                    </section>
                @endforeach
            </div>
        </div>
    @endif

    @if ($ungrouped->isNotEmpty())
        <section class="card mt-6 overflow-hidden">
            <header class="border-b border-zinc-100 bg-zinc-50/60 px-4 py-2.5 dark:border-zinc-800/60 dark:bg-zinc-900/60">
                <p class="font-medium">{{ __('admin.groups.ungrouped') }}</p>
            </header>
            @include('admin.groups.partials.monitor-list', ['monitors' => $ungrouped])
        </section>
    @endif
</x-admin.layout>
