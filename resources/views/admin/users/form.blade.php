@php($editing = $user->exists)
<x-admin.layout :title="$editing ? __('admin.users.edit') : __('admin.users.add')">
    <x-admin.page-header :title="$editing ? __('admin.users.edit') : __('admin.users.add')" :back="route('admin.users.index')" />

    <form method="POST" action="{{ $editing ? route('admin.users.update', $user) : route('admin.users.store') }}" class="card max-w-xl space-y-4 p-5">
        @csrf
        @if ($editing) @method('PUT') @endif
        <x-form.input name="name" :label="__('admin.users.name')" :value="$user->name" required />
        <x-form.input name="email" type="email" :label="__('admin.users.email')" :value="$user->email" required autocomplete="off" />
        <x-form.input name="password" type="password" :label="__('admin.users.password')" :required="! $editing" autocomplete="new-password" :hint="$editing ? __('admin.users.password_keep_hint') : __('admin.users.password_hint')" />
        <x-form.input name="password_confirmation" type="password" :label="__('admin.users.password_confirmation')" autocomplete="new-password" />
        <div class="flex items-center gap-2 pt-2">
            <button type="submit" class="btn-primary"><x-icon name="check" /> {{ __('admin.common.save') }}</button>
            <a href="{{ route('admin.users.index') }}" class="btn-ghost">{{ __('admin.common.cancel') }}</a>
        </div>
    </form>
</x-admin.layout>
