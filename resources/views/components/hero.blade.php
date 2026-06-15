@props(['title' => null, 'subtitle' => null])

<div {{ $attributes->merge(['class' => 'overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900']) }}>
    <div class="bg-gradient-to-r from-blue-50 via-indigo-50 to-purple-50 px-6 py-8 dark:from-blue-950/30 dark:via-indigo-950/30 dark:to-purple-950/30">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-4">
                @isset($avatar)
                    <div class="shrink-0">
                        {{ $avatar }}
                    </div>
                @endisset
                <div class="min-w-0 flex-1">
                    @if (isset($title))
                        <h1 class="text-2xl font-semibold tracking-tight text-gray-900 dark:text-white">{{ $title }}</h1>
                    @endif
                    @if (isset($subtitle))
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ $subtitle }}</p>
                    @endif
                    @isset($badges)
                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            {{ $badges }}
                        </div>
                    @endisset
                </div>
            </div>
            @isset($actions)
                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    {{ $actions }}
                </div>
            @endisset
        </div>
    </div>
    {{ $slot ?? '' }}
</div>
