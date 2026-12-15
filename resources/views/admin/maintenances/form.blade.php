@php
    $editing = $maintenance->exists;
    $startsAt = old('starts_at', $maintenance->starts_at->format('Y-m-d\TH:i'));
    $endsAt = old('ends_at', $maintenance->ends_at->format('Y-m-d\TH:i'));
@endphp
<x-admin.layout :title="$editing ? __('admin.maintenances.edit') : __('admin.maintenances.add')">
    <x-admin.page-header :title="$editing ? __('admin.maintenances.edit') : __('admin.maintenances.add')" :back="route('admin.maintenances.index')" />

    <form method="POST" action="{{ $editing ? route('admin.maintenances.update', $maintenance) : route('admin.maintenances.store') }}"
        x-data="{
            starts: @js($startsAt),
            ends: @js($endsAt),
            fmt(d) { const p = n => String(n).padStart(2, '0'); return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}T${p(d.getHours())}:${p(d.getMinutes())}`; },
            startNow() {
                const length = this.ends && this.starts ? Math.max(new Date(this.ends) - new Date(this.starts), 0) : 0;
                const now = new Date();
                this.starts = this.fmt(now);
                this.ends = this.fmt(new Date(now.getTime() + (length || 3600000)));
            },
        }"
        class="card max-w-2xl space-y-4 p-5">
        @csrf
        @if ($editing) @method('PUT') @endif

        <x-form.input name="title" :label="__('admin.maintenances.title')" :value="$maintenance->title" required />
        <x-form.textarea name="description" :label="__('admin.maintenances.description')" :value="$maintenance->description" rows="3" />

        <div>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-form.input name="starts_at" type="datetime-local" :label="__('admin.maintenances.starts_at')" x-model="starts" required />
                <x-form.input name="ends_at" type="datetime-local" :label="__('admin.maintenances.ends_at')" x-model="ends" required />
            </div>
            <button type="button" @click="startNow()" class="btn-ghost mt-2 -ml-2"><x-icon name="player-play" /> {{ __('admin.maintenances.start_now') }}</button>
        </div>

        <x-admin.monitor-picker :monitors="$monitors" :selected="$maintenance->monitors?->pluck('id')->all() ?? []" :label="__('admin.maintenances.affected_monitors')" />

        <x-form.toggle name="is_public" :label="__('admin.maintenances.is_public')" :hint="__('admin.maintenances.is_public_hint')" :checked="$maintenance->is_public" />

        <div class="flex items-center gap-2 pt-2">
            <button type="submit" class="btn-primary"><x-icon name="check" /> {{ __('admin.common.save') }}</button>
            <a href="{{ route('admin.maintenances.index') }}" class="btn-ghost">{{ __('admin.common.cancel') }}</a>
        </div>
    </form>
</x-admin.layout>
