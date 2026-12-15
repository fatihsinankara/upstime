{{-- Small colored dot for a MonitorStatus. Pulses when down. --}}
@props(['status', 'size' => 'size-2.5'])
@php($color = $status->color())
<span {{ $attributes->merge(['class' => 'relative inline-flex shrink-0 '.$size]) }} title="{{ $status->label() }}">
    @if ($status === \App\Enums\MonitorStatus::Down)
        <span class="absolute inline-flex size-full animate-ping rounded-full bg-down opacity-60"></span>
    @endif
    <span @class([
        'relative inline-flex size-full rounded-full',
        'bg-up' => $color === 'up',
        'bg-degraded' => $color === 'degraded',
        'bg-down' => $color === 'down',
        'bg-maintenance' => $color === 'maintenance',
        'bg-muted' => $color === 'muted',
    ])></span>
</span>
