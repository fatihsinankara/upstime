<x-layouts.base :title="__('admin.auth.sign_in')">
    <div class="relative grid min-h-screen place-items-center px-4 py-10">
        <div class="absolute right-4 top-4 flex items-center gap-1">
            <x-locale-switcher />
            <x-theme-toggle />
        </div>

        <div class="w-full max-w-sm">
            <div class="mb-8 text-center">
                <a href="{{ url('/') }}"><x-logo size="text-2xl" /></a>
                <p class="mt-2 text-sm text-zinc-500">{{ __('admin.auth.subtitle') }}</p>
            </div>

            <div class="card p-6">
                <x-flash />
                <form method="POST" action="{{ route('admin.login.store') }}" class="space-y-4">
                    @csrf
                    <x-form.input name="email" type="email" :label="__('admin.auth.email')" required autofocus autocomplete="username" />
                    <x-form.input name="password" type="password" :label="__('admin.auth.password')" required autocomplete="current-password" />
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" name="remember" value="1" @checked(old('remember')) class="size-4 rounded border-zinc-300 text-accent focus:ring-accent/30 dark:border-zinc-600 dark:bg-zinc-900">
                        {{ __('admin.auth.remember') }}
                    </label>
                    <button type="submit" class="btn-primary w-full">{{ __('admin.auth.sign_in') }}</button>
                </form>
            </div>

            <p class="mt-6 text-center text-sm">
                <a href="{{ url('/') }}" class="text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-100"><x-icon name="arrow-left" /> {{ __('admin.auth.back_to_status') }}</a>
            </p>
        </div>
    </div>
</x-layouts.base>
