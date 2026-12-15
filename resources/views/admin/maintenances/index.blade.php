@php
    $sections = [
        ['active', 'admin.maintenances.in_progress', $active, 'maintenance'],
        ['upcoming', 'admin.maintenances.upcoming', $upcoming, 'muted'],
        ['past', 'admin.maintenances.past', $past, 'up'],
    ];
@endphp
<x-admin.layout :title="__('admin.nav.maintenances')">
    <x-admin.page-header :title="__('admin.nav.maintenances')" :description="__('admin.maintenances.subtitle')">
        <x-slot:actions>
            <a href="{{ route('admin.maintenances.create') }}" class="btn-primary"><x-icon name="plus" /> {{ __('admin.maintenances.add') }}</a>
        </x-slot:actions>
    </x-admin.page-header>

    @if ($active->isEmpty() && $upcoming->isEmpty() && $past->isEmpty())
        <div class="card">
            <x-empty-state icon="calendar-event" :title="__('admin.maintenances.empty_title')" :description="__('admin.maintenances.empty_text')">
                <a href="{{ route('admin.maintenances.create') }}" class="btn-primary"><x-icon name="plus" /> {{ __('admin.maintenances.add') }}</a>
            </x-empty-state>
        </div>
    @else
        <div class="space-y-6">
            @foreach ($sections as [$key, $label, $items, $color])
                <section>
                    <h2 class="mb-2 flex items-center gap-2 text-sm font-semibold">
                        {{ __($label) }} <span class="text-xs font-normal text-zinc-500">{{ $items->count() }}</span>
                    </h2>
                    <div class="card overflow-hidden">
                        @forelse ($items as $maintenance)
                            <div class="flex items-center gap-3 border-b border-zinc-100 px-4 py-3 last:border-0 dark:border-zinc-800/60">
                                <div class="min-w-0 flex-1">
                                    <a href="{{ route('admin.maintenances.edit', $maintenance) }}" class="block truncate font-medium hover:underline">{{ $maintenance->title }}</a>
                                    <p class="mt-0.5 truncate text-xs text-zinc-500">
                                        {{ $maintenance->starts_at->isoFormat('lll') }} → {{ $maintenance->ends_at->isoFormat('lll') }}
                                        @if ($maintenance->monitors->isNotEmpty())· {{ $maintenance->monitors->pluck('name')->take(3)->join(', ') }}{{ $maintenance->monitors->count() > 3 ? ' +'.($maintenance->monitors->count() - 3) : '' }}@endif
                                    </p>
                                </div>
                                @unless ($maintenance->is_public)<span class="hidden sm:inline-flex"><x-badge icon="eye-off">{{ __('admin.common.private') }}</x-badge></span>@endunless
                                <x-badge :color="$maintenance->status()->color()">{{ $maintenance->status()->label() }}</x-badge>
                                <div class="flex items-center">
                                    <a href="{{ route('admin.maintenances.edit', $maintenance) }}" class="btn-ghost px-2" title="{{ __('admin.common.edit') }}" aria-label="{{ __('admin.common.edit') }}"><x-icon name="pencil" class="text-base" /></a>
                                    <x-admin.delete-form :action="route('admin.maintenances.destroy', $maintenance)" :confirm="__('admin.maintenances.confirm_delete', ['title' => $maintenance->title])" icon-only class="px-2" />
                                </div>
                            </div>
                        @empty
                            <p class="px-4 py-5 text-center text-sm text-zinc-500">{{ __('admin.maintenances.none_'.$key) }}</p>
                        @endforelse
                    </div>
                </section>
            @endforeach
        </div>
    @endif
</x-admin.layout>
