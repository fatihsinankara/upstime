@php
    $mask = fn (?string $v) => $v ? (strlen($v) > 10 ? substr($v, 0, 4).'••••••'.substr($v, -3) : '••••••') : '—';
    $summary = fn ($channel) => match ($channel->type) {
        \App\Enums\ChannelType::Mail => $channel->configValue('to') ?: '—',
        \App\Enums\ChannelType::Telegram => 'chat '.($channel->configValue('chat_id') ?: '—').' · '.$mask($channel->configValue('bot_token')),
        \App\Enums\ChannelType::Webhook => (parse_url((string) $channel->configValue('url'), PHP_URL_HOST) ?: '—').' · ••••••',
    };
@endphp
<x-admin.layout :title="__('admin.nav.channels')">
    <x-admin.page-header :title="__('admin.nav.channels')" :description="__('admin.channels.subtitle')">
        <x-slot:actions>
            <a href="{{ route('admin.channels.create') }}" class="btn-primary"><x-icon name="plus" /> {{ __('admin.channels.add') }}</a>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="card overflow-hidden">
        @forelse ($channels as $channel)
            <div class="flex items-center gap-3 border-b border-zinc-100 px-4 py-3 last:border-0 dark:border-zinc-800/60">
                <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-zinc-100 text-zinc-500 dark:bg-zinc-800"><x-icon :name="$channel->type->icon()" class="text-lg" /></span>
                <div class="min-w-0 flex-1">
                    <a href="{{ route('admin.channels.edit', $channel) }}" class="block truncate font-medium hover:underline">{{ $channel->name }}</a>
                    <p class="truncate text-xs text-zinc-500">{{ $channel->type->label() }} · {{ $summary($channel) }}</p>
                </div>
                @unless ($channel->is_active)<x-badge icon="player-pause">{{ __('admin.channels.inactive') }}</x-badge>@endunless
                <div class="flex items-center">
                    <form method="POST" action="{{ route('admin.channels.test', $channel) }}">
                        @csrf
                        <button type="submit" class="btn-ghost px-2.5"><x-icon name="send" class="text-base" /> <span class="hidden sm:inline">{{ __('admin.channels.send_test') }}</span></button>
                    </form>
                    <a href="{{ route('admin.channels.edit', $channel) }}" class="btn-ghost px-2" title="{{ __('admin.common.edit') }}" aria-label="{{ __('admin.common.edit') }}"><x-icon name="pencil" class="text-base" /></a>
                    <x-admin.delete-form :action="route('admin.channels.destroy', $channel)" :confirm="__('admin.channels.confirm_delete', ['name' => $channel->name])" icon-only class="px-2" />
                </div>
            </div>
        @empty
            <x-empty-state icon="bell" :title="__('admin.channels.empty_title')" :description="__('admin.channels.empty_text')">
                <a href="{{ route('admin.channels.create') }}" class="btn-primary"><x-icon name="plus" /> {{ __('admin.channels.add') }}</a>
            </x-empty-state>
        @endforelse
    </div>
</x-admin.layout>
