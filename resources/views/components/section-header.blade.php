<div {{ $attributes->merge(['class' => 'mb-6']) }}>
    @if (isset($title))
        <h2 class="text-lg font-semibold text-gray-900 dark:text-white">{{ $title }}</h2>
    @endif
    @if (isset($description))
        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $description }}</p>
    @endif
</div>
