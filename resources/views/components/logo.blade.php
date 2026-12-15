{{-- Ups!time wordmark. The "!" picks up the accent color. --}}
@props(['size' => 'text-lg'])
@php($name = \App\Models\Setting::get('site_name'))
@php($logo = \App\Models\Setting::get('logo_url'))
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2 font-semibold tracking-tight '.$size]) }}>
    @if ($logo)
        <img src="{{ $logo }}" alt="{{ $name }}" class="h-7 w-auto">
    @elseif ($name === 'Ups!time')
        <span>Ups<span class="text-accent">!</span>time</span>
    @else
        <span>{{ $name }}</span>
    @endif
</span>
