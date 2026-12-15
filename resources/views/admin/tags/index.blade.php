<x-admin.layout :title="__('admin.nav.tags')">
    <x-admin.page-header :title="__('admin.nav.tags')" :description="__('admin.tags.subtitle')">
        <x-slot:actions>
            <a href="{{ route('admin.tags.create') }}" class="btn-primary"><x-icon name="plus" /> {{ __('admin.tags.add') }}</a>
        </x-slot:actions>
    </x-admin.page-header>

    <div x-data="sortable(@js(route('admin.reorder', 'tags')))">
        @if ($tags->count() > 1)
            <div class="mb-3 flex min-h-5 items-center justify-between gap-3 text-xs text-zinc-500">
                <p>{{ __('admin.tags.order_hint') }}</p>
                <x-admin.sortable.status />
            </div>
        @endif

        <div class="card overflow-hidden">
            <div x-ref="list">
                @forelse ($tags as $tag)
                    <div data-sortable-id="{{ $tag->id }}" class="flex items-center gap-2 border-b border-zinc-100 bg-white px-2 py-2.5 last:border-0 sm:px-3 dark:border-zinc-800/60 dark:bg-zinc-900">
                        @if ($tags->count() > 1)<x-admin.sortable.handle />@endif
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('admin.tags.edit', $tag) }}" class="inline-block"><x-tag :tag="$tag" class="text-xs" /></a>
                        </div>
                        <a href="{{ route('admin.monitors.index', ['tag' => $tag->id]) }}" class="text-xs text-zinc-500 hover:underline">{{ trans_choice('admin.tags.monitors_count', $tag->monitors_count, ['count' => $tag->monitors_count]) }}</a>
                        <div class="flex items-center">
                            <a href="{{ route('admin.tags.edit', $tag) }}" class="btn-ghost px-2" title="{{ __('admin.common.edit') }}" aria-label="{{ __('admin.common.edit') }}"><x-icon name="pencil" class="text-base" /></a>
                            <x-admin.delete-form :action="route('admin.tags.destroy', $tag)" :confirm="__('admin.tags.confirm_delete', ['name' => $tag->name])" icon-only class="px-2" />
                        </div>
                    </div>
                @empty
                    <x-empty-state icon="tags" :title="__('admin.tags.empty_title')" :description="__('admin.tags.empty_text')">
                        <a href="{{ route('admin.tags.create') }}" class="btn-primary"><x-icon name="plus" /> {{ __('admin.tags.add') }}</a>
                    </x-empty-state>
                @endforelse
            </div>
        </div>
    </div>
</x-admin.layout>
