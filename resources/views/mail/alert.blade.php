<x-mail::message>
# {{ $alert->emoji }} {{ $alert->title }}

@if ($alert->body !== '')
{{ $alert->body }}

@endif
<x-mail::button :url="$alert->url" :color="$alert->color === 'down' ? 'error' : ($alert->color === 'up' ? 'success' : 'primary')">
{{ __('notifications.mail.button', [], \App\Notifications\AlertMessage::locale()) }}
</x-mail::button>

<small>{{ $alert->time->format('Y-m-d H:i:s T') }}</small>
</x-mail::message>
