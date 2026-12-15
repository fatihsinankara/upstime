<x-admin.layout :title="__('admin.nav.profile')">
    <x-admin.page-header :title="__('admin.nav.profile')" :description="__('admin.profile.subtitle')" />

    <form method="POST" action="{{ route('admin.profile.update') }}" class="max-w-xl space-y-6">
        @csrf
        @method('PUT')

        <section class="card space-y-4 p-5">
            <h2 class="text-sm font-semibold">{{ __('admin.profile.section_account') }}</h2>
            <x-form.input name="name" :label="__('admin.users.name')" :value="$user->name" required />
            <x-form.input name="email" type="email" :label="__('admin.users.email')" :value="$user->email" required />
        </section>

        <section class="card space-y-4 p-5">
            <h2 class="text-sm font-semibold">{{ __('admin.profile.section_password') }}</h2>
            <x-form.input name="password" type="password" :label="__('admin.profile.new_password')" autocomplete="new-password" :hint="__('admin.users.password_keep_hint')" />
            <x-form.input name="password_confirmation" type="password" :label="__('admin.users.password_confirmation')" autocomplete="new-password" />
            <x-form.input name="current_password" type="password" :label="__('admin.profile.current_password')" autocomplete="current-password" :hint="__('admin.profile.current_password_hint')" />
        </section>

        <button type="submit" class="btn-primary"><x-icon name="check" /> {{ __('admin.common.save') }}</button>
    </form>
</x-admin.layout>
