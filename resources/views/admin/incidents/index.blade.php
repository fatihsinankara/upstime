<x-admin.layout :title="__('admin.nav.incidents')">
    <x-admin.page-header :title="__('admin.nav.incidents')" :description="__('admin.incidents.subtitle')">
        <x-slot:actions>
            <a href="{{ route('admin.incidents.create') }}" class="btn-primary"><x-icon name="plus" /> {{ __('admin.incidents.add') }}</a>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="mb-4 inline-flex rounded-lg border border-zinc-200 p-0.5 text-sm dark:border-zinc-800">
        @foreach (['' => __('admin.common.all'), 'open' => __('admin.incidents.open'), 'resolved' => __('admin.incidents.resolved')] as $key => $label)
            <a href="{{ route('admin.incidents.index', $key ? ['status' => $key] : []) }}" @class([
                'rounded-md px-3 py-1.5 font-medium transition',
                'bg-zinc-100 dark:bg-zinc-800' => (string) $filter === (string) $key,
                'text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-100' => (string) $filter !== (string) $key,
            ])>{{ $label }}</a>
        @endforeach
    </div>

    <div class="card overflow-hidden">
        @forelse ($incidents as $incident)
            <div class="flex items-center gap-3 border-b border-zinc-100 px-4 py-3 last:border-0 hover:bg-zinc-50 dark:border-zinc-800/60 dark:hover:bg-zinc-800/40">
                <div class="min-w-0 flex-1">
                    <a href="{{ route('admin.incidents.show', $incident) }}" class="block truncate font-medium hover:underline">{{ $incident->title }}</a>
                    <p class="mt-0.5 flex flex-wrap items-center gap-x-2 text-xs text-zinc-500">
                        <span>{{ $incident->started_at->isoFormat('lll') }}</span>
                        @if ($incident->monitors->isNotEmpty())<span>· {{ $incident->monitors->pluck('name')->take(3)->join(', ') }}{{ $incident->monitors->count() > 3 ? ' +'.($incident->monitors->count() - 3) : '' }}</span>@endif
                    </p>
                </div>
                <div class="hidden items-center gap-1.5 sm:flex">
                    <x-badge :icon="$incident->is_auto ? 'robot' : 'user'">{{ $incident->is_auto ? __('admin.incidents.auto') : __('admin.incidents.manual') }}</x-badge>
                    <x-badge :color="$incident->impact->color()">{{ $incident->impact->label() }}</x-badge>
                </div>
                <x-badge :color="$incident->status->color()" :icon="$incident->status->icon()">{{ $incident->status->label() }}</x-badge>
                <div class="flex items-center">
                    <a href="{{ route('admin.incidents.edit', $incident) }}" class="btn-ghost px-2" title="{{ __('admin.common.edit') }}" aria-label="{{ __('admin.common.edit') }}"><x-icon name="pencil" class="text-base" /></a>
                    <x-admin.delete-form :action="route('admin.incidents.destroy', $incident)" :confirm="__('admin.incidents.confirm_delete', ['title' => $incident->title])" icon-only class="px-2" />
                </div>
            </div>
        @empty
            <x-empty-state icon="shield-check" :title="__('admin.incidents.empty_title')" :description="__('admin.incidents.empty_text')">
                <a href="{{ route('admin.incidents.create') }}" class="btn-primary"><x-icon name="plus" /> {{ __('admin.incidents.add') }}</a>
            </x-empty-state>
        @endforelse
    </div>

    <div class="mt-4">{{ $incidents->links() }}</div>
</x-admin.layout>
