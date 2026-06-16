<div {{ $attributes->merge(['class' => 'border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900']) }}>
    @if ($slot ?? false)
        {{ $slot }}
    @endif
</div>
