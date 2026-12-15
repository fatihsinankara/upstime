{{-- Session flash messages: success / error / info --}}
@foreach (['success' => ['up', 'circle-check'], 'error' => ['down', 'alert-circle'], 'info' => ['maintenance', 'info-circle']] as $key => [$color, $icon])
    @if (session($key))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)" x-transition.opacity
            @class([
                'mb-4 flex items-start gap-2 rounded-lg border px-4 py-3 text-sm',
                'border-up/30 bg-up/10 text-up' => $color === 'up',
                'border-down/30 bg-down/10 text-down' => $color === 'down',
                'border-maintenance/30 bg-maintenance/10 text-maintenance' => $color === 'maintenance',
            ])>
            <x-icon :name="$icon" class="mt-0.5 text-base" />
            <span class="flex-1">{{ session($key) }}</span>
            <button type="button" @click="show = false" class="opacity-60 hover:opacity-100"><x-icon name="x" /></button>
        </div>
    @endif
@endforeach
