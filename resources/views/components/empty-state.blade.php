<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center rounded-xl border border-dashed border-gray-300 bg-gray-50 px-6 py-10 text-center dark:border-gray-600 dark:bg-gray-800/50']) }}>
    @isset($icon)
        <div class="mb-3 text-gray-400 dark:text-gray-500">{{ $icon }}</div>
    @endisset
    @if (isset($title))
        <h3 class="text-sm font-medium text-gray-900 dark:text-white">{{ $title }}</h3>
    @endif
    @if (isset($description))
        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $description }}</p>
    @endif
    {{ $slot ?? '' }}
</div>
