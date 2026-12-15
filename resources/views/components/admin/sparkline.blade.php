{{-- Inline SVG response-time sparkline. $values: ordered list of ms (nulls = gaps). --}}
@props(['values' => [], 'width' => 640, 'height' => 90])
@php
    $points = collect($values)->values();
    $numbers = $points->filter(fn ($v) => $v !== null);
    $max = max((int) $numbers->max(), 1);
    $min = (int) $numbers->min();
    $count = $points->count();
    $pad = 6;
    $step = $count > 1 ? ($width - 2 * $pad) / ($count - 1) : 0;
    $coords = [];
    foreach ($points as $i => $v) {
        $x = $count > 1 ? $pad + $i * $step : $width / 2;
        $range = max($max - $min, 1);
        $y = $v === null ? null : ($max === $min ? $height / 2 : $height - $pad - (($v - $min) / $range) * ($height - 2 * $pad));
        $coords[] = [round($x, 1), $y === null ? null : round($y, 1)];
    }
    // Break the line wherever a value is missing.
    $segments = [];
    $current = [];
    foreach ($coords as [$x, $y]) {
        if ($y === null) {
            if ($current) { $segments[] = $current; }
            $current = [];
            continue;
        }
        $current[] = $x.','.$y;
    }
    if ($current) { $segments[] = $current; }
@endphp
@if ($numbers->isEmpty())
    <p class="py-6 text-center text-sm text-zinc-500">{{ __('admin.monitors.no_checks') }}</p>
@else
    <div {{ $attributes }}>
        <svg viewBox="0 0 {{ $width }} {{ $height }}" preserveAspectRatio="none" class="h-24 w-full text-accent" role="img" aria-label="{{ __('admin.monitors.response_time') }}">
            @foreach ($segments as $segment)
                @if (count($segment) === 1)
                    @php([$sx, $sy] = explode(',', $segment[0]))
                    <circle cx="{{ $sx }}" cy="{{ $sy }}" r="2" fill="currentColor" />
                @else
                    <polyline points="{{ implode(' ', $segment) }}" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke" />
                @endif
            @endforeach
        </svg>
        <div class="mt-1 flex justify-between text-xs text-zinc-500">
            <span>{{ __('admin.monitors.min') }} {{ $min }} ms</span>
            <span>{{ __('admin.monitors.max') }} {{ $max }} ms</span>
        </div>
    </div>
@endif
