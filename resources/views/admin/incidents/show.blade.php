<x-admin.layout :title="$incident->title">
    <x-admin.page-header :title="$incident->title" :back="route('admin.incidents.index')">
        <x-slot:actions>
            @unless ($incident->isResolved())
                <form method="POST" action="{{ route('admin.incidents.updates.store', $incident) }}">
                    @csrf
                    <input type="hidden" name="status" value="resolved">
                    <input type="hidden" name="message" value="{{ __('admin.incidents.resolved_message') }}">
                    <button type="submit" class="btn-secondary"><x-icon name="circle-check" class="text-up" /> {{ __('admin.incidents.resolve') }}</button>
                </form>
            @endunless
            <a href="{{ route('admin.incidents.edit', $incident) }}" class="btn-secondary"><x-icon name="pencil" /> {{ __('admin.common.edit') }}</a>
            <x-admin.delete-form :action="route('admin.incidents.destroy', $incident)" :confirm="__('admin.incidents.confirm_delete', ['title' => $incident->title])" class="border border-down/30" />
        </x-slot:actions>
    </x-admin.page-header>

    <div class="flex flex-wrap items-center gap-2">
        <x-badge :color="$incident->status->color()" :icon="$incident->status->icon()">{{ $incident->status->label() }}</x-badge>
        <x-badge :color="$incident->impact->color()">{{ __('admin.incidents.impact') }}: {{ $incident->impact->label() }}</x-badge>
        <x-badge :icon="$incident->is_auto ? 'robot' : 'user'">{{ $incident->is_auto ? __('admin.incidents.auto') : __('admin.incidents.manual') }}</x-badge>
        <x-badge :icon="$incident->is_public ? 'eye' : 'eye-off'">{{ $incident->is_public ? __('admin.common.public') : __('admin.common.private') }}</x-badge>
        <span class="text-sm text-zinc-500">{{ $incident->started_at->isoFormat('lll') }}@if ($incident->resolved_at) → {{ $incident->resolved_at->isoFormat('lll') }}@endif</span>
    </div>

    @if ($incident->monitors->isNotEmpty())
        <p class="mt-3 flex flex-wrap items-center gap-1.5 text-sm text-zinc-500">
            {{ __('admin.incidents.affected_monitors') }}:
            @foreach ($incident->monitors as $monitor)
                <a href="{{ route('admin.monitors.show', $monitor) }}" class="rounded-md bg-zinc-100 px-2 py-0.5 text-xs text-zinc-700 hover:underline dark:bg-zinc-800 dark:text-zinc-300">{{ $monitor->name }}</a>
            @endforeach
        </p>
    @endif

    <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_20rem]">
        {{-- Timeline --}}
        <section class="card p-5 lg:order-1">
            <h2 class="mb-4 text-sm font-semibold">{{ __('admin.incidents.timeline') }}</h2>
            @forelse ($incident->updates as $update)
                <div class="relative flex gap-3 pb-6 last:pb-0">
                    @unless ($loop->last)<span class="absolute left-[11px] top-6 h-full w-px bg-zinc-200 dark:bg-zinc-800"></span>@endunless
                    <span @class([
                        'relative mt-0.5 grid size-6 shrink-0 place-items-center rounded-full',
                        'bg-down/10 text-down' => $update->status->color() === 'down',
                        'bg-degraded/10 text-degraded' => $update->status->color() === 'degraded',
                        'bg-maintenance/10 text-maintenance' => $update->status->color() === 'maintenance',
                        'bg-up/10 text-up' => $update->status->color() === 'up',
                    ])><x-icon :name="$update->status->icon()" class="text-sm" /></span>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-2">
                            <p class="text-sm font-medium">{{ $update->status->label() }}
                                <span class="ml-1 text-xs font-normal text-zinc-500" title="{{ $update->created_at->toDateTimeString() }}">{{ $update->created_at->isoFormat('lll') }}</span>
                            </p>
                            <x-admin.delete-form :action="route('admin.incidents.updates.destroy', [$incident, $update])" :confirm="__('admin.incidents.confirm_delete_update')" icon-only class="-mt-1 px-1.5" />
                        </div>
                        <p class="mt-1 whitespace-pre-line text-sm text-zinc-600 dark:text-zinc-400">{{ $update->message }}</p>
                    </div>
                </div>
            @empty
                <x-empty-state icon="messages" :title="__('admin.incidents.no_updates')" class="py-8" />
            @endforelse
        </section>

        {{-- Add update --}}
        <section class="card h-fit p-5 lg:order-2">
            <h2 class="mb-4 text-sm font-semibold">{{ __('admin.incidents.add_update') }}</h2>
            <form method="POST" action="{{ route('admin.incidents.updates.store', $incident) }}" class="space-y-4">
                @csrf
                <x-form.select name="status" :label="__('admin.incidents.status')" :value="$incident->status" :options="collect(\App\Enums\IncidentStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()" />
                <x-form.textarea name="message" :label="__('admin.incidents.message')" rows="4" required />
                <button type="submit" class="btn-primary w-full"><x-icon name="send" /> {{ __('admin.incidents.post_update') }}</button>
            </form>
        </section>
    </div>
</x-admin.layout>
