@php($editing = $group->exists)
<x-admin.layout :title="$editing ? __('admin.groups.edit') : __('admin.groups.add')">
    <x-admin.page-header :title="$editing ? __('admin.groups.edit') : __('admin.groups.add')" :back="route('admin.groups.index')" />

    <form method="POST" action="{{ $editing ? route('admin.groups.update', $group) : route('admin.groups.store') }}" class="card max-w-2xl space-y-4 p-5">
        @csrf
        @if ($editing) @method('PUT') @endif
        <x-form.input name="name" :label="__('admin.groups.name')" :value="$group->name" required />
        <x-form.input name="slug" :label="__('admin.groups.slug')" :value="$group->slug" :hint="__('admin.groups.slug_hint')" />
        <x-form.textarea name="description" :label="__('admin.groups.description')" :value="$group->description" rows="3" />
        <x-form.toggle name="is_visible" :label="__('admin.groups.is_visible')" :hint="__('admin.groups.is_visible_hint')" :checked="$group->is_visible" />
        <x-form.toggle name="is_collapsed" :label="__('admin.groups.is_collapsed')" :hint="__('admin.groups.is_collapsed_hint')" :checked="$group->is_collapsed" />
        <div class="flex items-center gap-2 pt-2">
            <button type="submit" class="btn-primary"><x-icon name="check" /> {{ __('admin.common.save') }}</button>
            <a href="{{ route('admin.groups.index') }}" class="btn-ghost">{{ __('admin.common.cancel') }}</a>
        </div>
    </form>
</x-admin.layout>
