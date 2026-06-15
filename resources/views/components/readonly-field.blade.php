@props([
    'label' => '',
    'value' => '',
    'placeholder' => '—',
])

<div {{ $attributes->merge(['class' => 'rounded-lg border border-gray-100 bg-gray-50 px-4 py-3 dark:border-gray-800 dark:bg-gray-800/50']) }}>
    <dt class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">{{ $label }}</dt>
    <dd class="mt-1 text-sm text-gray-900 dark:text-white">
        @if (filled($value))
            {{ $value }}
        @else
            <span class="text-gray-400 dark:text-gray-500">{{ $placeholder }}</span>
        @endif
    </dd>
</div>
