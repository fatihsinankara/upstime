<x-admin.layout :title="__('admin.nav.users')">
    <x-admin.page-header :title="__('admin.nav.users')" :description="__('admin.users.subtitle')">
        <x-slot:actions>
            <a href="{{ route('admin.users.create') }}" class="btn-primary"><x-icon name="plus" /> {{ __('admin.users.add') }}</a>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="card overflow-hidden">
        @foreach ($users as $user)
            <div class="flex items-center gap-3 border-b border-zinc-100 px-4 py-3 last:border-0 dark:border-zinc-800/60">
                <span class="grid size-9 shrink-0 place-items-center rounded-full bg-accent/10 text-sm font-semibold text-accent">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                <div class="min-w-0 flex-1">
                    <a href="{{ route('admin.users.edit', $user) }}" class="block truncate font-medium hover:underline">{{ $user->name }}@if ($user->is(auth()->user())) <x-badge color="accent" class="ml-1">{{ __('admin.users.you') }}</x-badge>@endif</a>
                    <p class="truncate text-xs text-zinc-500">{{ $user->email }}</p>
                </div>
                <div class="flex items-center">
                    <a href="{{ route('admin.users.edit', $user) }}" class="btn-ghost px-2" title="{{ __('admin.common.edit') }}" aria-label="{{ __('admin.common.edit') }}"><x-icon name="pencil" class="text-base" /></a>
                    @unless ($user->is(auth()->user()))
                        <x-admin.delete-form :action="route('admin.users.destroy', $user)" :confirm="__('admin.users.confirm_delete', ['name' => $user->name])" icon-only class="px-2" />
                    @endunless
                </div>
            </div>
        @endforeach
    </div>
</x-admin.layout>
