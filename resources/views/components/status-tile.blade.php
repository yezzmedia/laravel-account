@props([
    'label' => '',
    'value' => '',
    'hint' => null,
    'tone' => 'neutral',
])

@php
    $valueClass = match ($tone) {
        'success' => 'text-emerald-600 dark:text-emerald-400',
        'warning' => 'text-amber-600 dark:text-amber-400',
        'danger' => 'text-rose-600 dark:text-rose-400',
        'info' => 'text-blue-600 dark:text-blue-400',
        default => 'text-gray-900 dark:text-white',
    };
@endphp

<div {{ $attributes->merge(['class' => 'rounded-lg border border-gray-100 bg-gray-50 px-3 py-2 dark:border-gray-800 dark:bg-gray-800/50']) }}>
    <div class="text-[0.7rem] font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">{{ $label }}</div>
    <div class="mt-0.5 text-sm font-semibold {{ $valueClass }}">{{ $value }}</div>
    @if ($hint)
        <div class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">{{ $hint }}</div>
    @endif
</div>
