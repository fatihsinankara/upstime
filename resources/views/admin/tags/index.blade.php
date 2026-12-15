<x-admin.layout :title="__('admin.nav.tags')">
    <x-admin.page-header :title="__('admin.nav.tags')" :description="__('admin.tags.subtitle')">
        <x-slot:actions>
            <a href="{{ route('admin.tags.create') }}" class="btn-primary"><x-icon name="plus" /> {{ __('admin.tags.add') }}</a>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="card overflow-hidden">
        @forelse ($tags as $tag)
            <div class="flex items-center gap-3 border-b border-zinc-100 px-4 py-3 last:border-0 dark:border-zinc-800/60">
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
</x-admin.layout>
