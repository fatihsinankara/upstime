@php
    $editing = $incident->exists;
    $startedAt = old('started_at', ($incident->started_at ?? now())->format('Y-m-d\TH:i'));
@endphp
<x-admin.layout :title="$editing ? __('admin.incidents.edit') : __('admin.incidents.add')">
    <x-admin.page-header :title="$editing ? __('admin.incidents.edit') : __('admin.incidents.add')"
        :back="$editing ? route('admin.incidents.show', $incident) : route('admin.incidents.index')" />

    <form method="POST" action="{{ $editing ? route('admin.incidents.update', $incident) : route('admin.incidents.store') }}" class="card max-w-2xl space-y-4 p-5">
        @csrf
        @if ($editing) @method('PUT') @endif

        <x-form.input name="title" :label="__('admin.incidents.title')" :value="$incident->title" required />

        <div class="grid gap-4 sm:grid-cols-2">
            <x-form.select name="impact" :label="__('admin.incidents.impact')" :value="$incident->impact" :options="collect(\App\Enums\IncidentImpact::cases())->mapWithKeys(fn ($i) => [$i->value => $i->label()])->all()" />
            <x-form.input name="started_at" type="datetime-local" :label="__('admin.incidents.started_at')" :value="$startedAt" required />
        </div>

        <x-admin.monitor-picker :monitors="$monitors" :selected="$incident->monitors?->pluck('id')->all() ?? []" :label="__('admin.incidents.affected_monitors')" />

        @unless ($editing)
            <div class="space-y-4 rounded-lg bg-zinc-50 p-4 dark:bg-zinc-800/50">
                <x-form.select name="status" :label="__('admin.incidents.status')" :value="$incident->status" :options="collect(\App\Enums\IncidentStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()" />
                <x-form.textarea name="message" :label="__('admin.incidents.first_update')" rows="4" :hint="__('admin.incidents.first_update_hint')" required />
            </div>
        @endunless

        <x-form.toggle name="is_public" :label="__('admin.incidents.is_public')" :hint="__('admin.incidents.is_public_hint')" :checked="$incident->is_public" />

        <div class="flex items-center gap-2 pt-2">
            <button type="submit" class="btn-primary"><x-icon name="check" /> {{ __('admin.common.save') }}</button>
            <a href="{{ $editing ? route('admin.incidents.show', $incident) : route('admin.incidents.index') }}" class="btn-ghost">{{ __('admin.common.cancel') }}</a>
        </div>
    </form>
</x-admin.layout>
