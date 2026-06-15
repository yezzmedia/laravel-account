@props([
    'value' => 0,
    'max' => 100,
    'tone' => 'info',
    'label' => null,
])

@php
    $percent = $max > 0 ? max(0, min(100, (int) round(($value / $max) * 100))) : 0;
    $barClass = match ($tone) {
        'success' => 'bg-emerald-500',
        'warning' => 'bg-amber-500',
        'danger' => 'bg-rose-500',
        'info' => 'bg-blue-500',
        default => 'bg-blue-500',
    };
@endphp

<div {{ $attributes }}>
    @if ($label)
        <div class="mb-1 flex items-center justify-between text-xs text-gray-600 dark:text-gray-400">
            <span>{{ $label }}</span>
            <span class="font-medium">{{ $percent }}%</span>
        </div>
    @endif
    <div class="h-2 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700" role="progressbar" aria-valuenow="{{ $value }}" aria-valuemin="0" aria-valuemax="{{ $max }}" aria-label="{{ $label ?? 'Progress' }}">
        <div class="h-full {{ $barClass }} transition-all duration-300" style="width: {{ $percent }}%"></div>
    </div>
</div>
