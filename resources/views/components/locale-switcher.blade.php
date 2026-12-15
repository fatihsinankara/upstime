<div x-data="{ open: false }" class="relative" {{ $attributes }}>
    <button type="button" @click="open = !open" @click.outside="open = false" class="btn-ghost px-2.5" aria-label="{{ __('common.language') }}">
        <x-icon name="language" class="text-lg" />
        <span class="text-xs uppercase">{{ app()->getLocale() }}</span>
    </button>
    <div x-cloak x-show="open" x-transition.opacity class="card absolute right-0 z-20 mt-1 w-36 overflow-hidden p-1 shadow-lg">
        @foreach (config('upstime.locales') as $code => $label)
            <a href="{{ route('locale.switch', $code) }}" @class([
                'flex items-center justify-between rounded-md px-2.5 py-1.5 text-sm hover:bg-zinc-100 dark:hover:bg-zinc-800',
                'font-semibold text-accent' => app()->getLocale() === $code,
            ])>
                {{ $label }}
                @if (app()->getLocale() === $code)<x-icon name="check" />@endif
            </a>
        @endforeach
    </div>
</div>
