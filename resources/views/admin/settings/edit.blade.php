<x-admin.layout :title="__('admin.nav.settings')">
    <x-admin.page-header :title="__('admin.nav.settings')" :description="__('admin.settings.subtitle')" />

    <form method="POST" action="{{ route('admin.settings.update') }}" class="max-w-2xl space-y-6">
        @csrf
        @method('PUT')

        <section class="card space-y-4 p-5">
            <h2 class="text-sm font-semibold">{{ __('admin.settings.section_site') }}</h2>
            <x-form.input name="site_name" :label="__('admin.settings.site_name')" :value="$values['site_name']" required />
            <x-form.textarea name="site_description" :label="__('admin.settings.site_description')" :value="$values['site_description']" rows="2" :hint="__('admin.settings.site_description_hint')" />
            <x-form.input name="logo_url" type="url" :label="__('admin.settings.logo_url')" :value="$values['logo_url']" placeholder="https://" :hint="__('admin.settings.logo_url_hint')" />
            <div x-data="{ color: @js(old('accent_color', $values['accent_color'])) }">
                <label for="accent_color" class="label">{{ __('admin.settings.accent_color') }}</label>
                <div class="flex items-center gap-2">
                    <input type="color" id="accent_color" name="accent_color" x-model="color" class="h-10 w-14 cursor-pointer rounded-lg border border-zinc-300 bg-white p-1 dark:border-zinc-700 dark:bg-zinc-900">
                    <input type="text" x-model="color" maxlength="7" class="input w-32 font-mono" aria-label="{{ __('admin.settings.accent_color') }}">
                </div>
                <x-form.error name="accent_color" />
            </div>
            <x-form.textarea name="footer_text" :label="__('admin.settings.footer_text')" :value="$values['footer_text']" rows="2" />
            <x-form.input name="support_url" type="url" :label="__('admin.settings.support_url')" :value="$values['support_url']" placeholder="https://" :hint="__('admin.settings.support_url_hint')" />
        </section>

        <section class="card space-y-4 p-5">
            <h2 class="text-sm font-semibold">{{ __('admin.settings.section_language') }}</h2>
            <x-form.select name="default_locale" :label="__('admin.settings.default_locale')" :value="$values['default_locale']" :options="config('upstime.locales')" :hint="__('admin.settings.default_locale_hint')" />
        </section>

        <button type="submit" class="btn-primary"><x-icon name="check" /> {{ __('admin.common.save') }}</button>
    </form>
</x-admin.layout>
