@php
    $editing = $channel->exists;
    $mask = fn (?string $v) => $v ? (strlen($v) > 10 ? substr($v, 0, 4).'••••••'.substr($v, -3) : '••••••') : '';
    $secretHint = $editing ? __('admin.channels.secret_hint') : null;
@endphp
<x-admin.layout :title="$editing ? __('admin.channels.edit') : __('admin.channels.add')">
    <x-admin.page-header :title="$editing ? __('admin.channels.edit') : __('admin.channels.add')" :back="route('admin.channels.index')" />

    <form method="POST" action="{{ $editing ? route('admin.channels.update', $channel) : route('admin.channels.store') }}"
        x-data="{ type: @js(old('type', $channel->type->value)) }" class="card max-w-2xl space-y-4 p-5">
        @csrf
        @if ($editing) @method('PUT') @endif

        @if ($editing)
            <div>
                <span class="label">{{ __('admin.channels.type') }}</span>
                <p class="flex items-center gap-2 text-sm"><x-icon :name="$channel->type->icon()" class="text-lg" /> {{ $channel->type->label() }}</p>
            </div>
        @else
            <div>
                <span class="label">{{ __('admin.channels.type') }}</span>
                <input type="hidden" name="type" :value="type">
                <div class="grid gap-2 sm:grid-cols-3">
                    @foreach (\App\Enums\ChannelType::cases() as $case)
                        <button type="button" @click="type = '{{ $case->value }}'"
                            :class="type === '{{ $case->value }}' ? 'border-accent bg-accent/5 text-accent' : 'border-zinc-200 text-zinc-600 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-800'"
                            class="flex items-center gap-2 rounded-lg border px-3 py-2 text-left text-sm transition">
                            <x-icon :name="$case->icon()" class="text-lg" /> <span class="truncate">{{ $case->label() }}</span>
                        </button>
                    @endforeach
                </div>
                <x-form.error name="type" />
            </div>
        @endif

        <x-form.input name="name" :label="__('admin.channels.name')" :value="$channel->name" required />

        {{-- Mail --}}
        <div @if (! $editing) x-cloak x-show="type === 'mail'" @elseif ($channel->type !== \App\Enums\ChannelType::Mail) hidden @endif>
            <x-form.input name="config[to]" :label="__('admin.channels.mail_to')" :value="old('config.to', $channel->configValue('to'))" placeholder="ops@example.com, team@example.com" :hint="__('admin.channels.mail_to_hint')" />
            <x-form.error name="config.to" />
        </div>

        {{-- Telegram --}}
        <div class="space-y-4" @if (! $editing) x-cloak x-show="type === 'telegram'" @elseif ($channel->type !== \App\Enums\ChannelType::Telegram) hidden @endif>
            <div>
                <x-form.input name="config[bot_token]" :label="__('admin.channels.bot_token')" :value="old('config.bot_token')" autocomplete="off"
                    :placeholder="$editing ? $mask($channel->configValue('bot_token')) : '123456:ABC-DEF…'" :hint="$secretHint ?? __('admin.channels.bot_token_hint')" />
                <x-form.error name="config.bot_token" />
            </div>
            <div>
                <x-form.input name="config[chat_id]" :label="__('admin.channels.chat_id')" :value="old('config.chat_id', $channel->configValue('chat_id'))" placeholder="-1001234567890" :hint="__('admin.channels.chat_id_hint')" />
                <x-form.error name="config.chat_id" />
            </div>
        </div>

        {{-- Webhook --}}
        <div @if (! $editing) x-cloak x-show="type === 'webhook'" @elseif ($channel->type !== \App\Enums\ChannelType::Webhook) hidden @endif>
            <x-form.input name="config[url]" :label="__('admin.channels.webhook_url')" :value="old('config.url')" autocomplete="off"
                :placeholder="$editing ? (parse_url((string) $channel->configValue('url'), PHP_URL_HOST) ?: '').' ••••••' : 'https://hooks.slack.com/services/…'" :hint="$secretHint ?? __('admin.channels.webhook_url_hint')" />
            <x-form.error name="config.url" />
        </div>

        <x-form.toggle name="is_active" :label="__('admin.channels.is_active')" :hint="__('admin.channels.is_active_hint')" :checked="$channel->is_active" />

        <div class="flex items-center gap-2 pt-2">
            <button type="submit" class="btn-primary"><x-icon name="check" /> {{ __('admin.common.save') }}</button>
            <a href="{{ route('admin.channels.index') }}" class="btn-ghost">{{ __('admin.common.cancel') }}</a>
        </div>
    </form>
</x-admin.layout>
