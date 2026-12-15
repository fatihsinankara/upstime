<x-admin.layout :title="__('admin.nav.groups')">
    <x-admin.page-header :title="__('admin.nav.groups')" :description="__('admin.groups.subtitle')">
        <x-slot:actions>
            <a href="{{ route('admin.groups.create') }}" class="btn-primary"><x-icon name="plus" /> {{ __('admin.groups.add') }}</a>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="card overflow-hidden">
        @forelse ($groups as $group)
            <div class="flex items-center gap-3 border-b border-zinc-100 px-4 py-3 last:border-0 dark:border-zinc-800/60">
                <div class="flex flex-col">
                    @foreach (['up' => 'arrow-up', 'down' => 'arrow-down'] as $direction => $icon)
                        <form method="POST" action="{{ route('admin.groups.move', [$group, $direction]) }}">
                            @csrf
                            <button type="submit" @disabled(($direction === 'up' && $loop->parent->first) || ($direction === 'down' && $loop->parent->last))
                                class="grid size-5 place-items-center rounded text-zinc-400 hover:bg-zinc-100 hover:text-zinc-900 disabled:pointer-events-none disabled:opacity-30 dark:hover:bg-zinc-800 dark:hover:text-zinc-100"
                                aria-label="{{ __('admin.groups.move_'.$direction) }}" title="{{ __('admin.groups.move_'.$direction) }}">
                                <x-icon :name="$icon" class="text-sm" />
                            </button>
                        </form>
                    @endforeach
                </div>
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
            </div>
        @empty
            <x-empty-state icon="folders" :title="__('admin.groups.empty_title')" :description="__('admin.groups.empty_text')">
                <a href="{{ route('admin.groups.create') }}" class="btn-primary"><x-icon name="plus" /> {{ __('admin.groups.add') }}</a>
            </x-empty-state>
        @endforelse
    </div>
</x-admin.layout>
