@props([
    'icon' => null,
    'color' => 'gray',
    'size' => 'md',
])

@php
    $colorClasses = match ($color) {
        'amber' => 'bg-amber-50 text-amber-500 dark:bg-amber-900/20',
        'blue' => 'bg-blue-50 text-blue-500 dark:bg-blue-900/20',
        'emerald' => 'bg-emerald-50 text-emerald-500 dark:bg-emerald-900/20',
        'purple' => 'bg-purple-50 text-purple-500 dark:bg-purple-900/20',
        'indigo' => 'bg-indigo-50 text-indigo-500 dark:bg-indigo-900/20',
        'rose' => 'bg-rose-50 text-rose-500 dark:bg-rose-900/20',
        'sky' => 'bg-sky-50 text-sky-500 dark:bg-sky-900/20',
        default => 'bg-gray-50 text-gray-500 dark:bg-gray-800',
    };

    $sizeClasses = match ($size) {
        'sm' => 'h-7 w-7',
        'md' => 'h-9 w-9',
        'lg' => 'h-10 w-10',
        default => 'h-9 w-9',
    };

    $iconSize = match ($size) {
        'sm' => 'h-3.5 w-3.5',
        'md' => 'h-4 w-4',
        'lg' => 'h-5 w-5',
        default => 'h-4 w-4',
    };
@endphp

<div {{ $attributes->merge(['class' => "flex shrink-0 items-center justify-center rounded-lg {$colorClasses} {$sizeClasses}"]) }}>
    @isset($icon)
        <x-account::icon :name="$icon" :class="$iconSize" />
    @else
        {{ $slot }}
    @endisset
</div>
