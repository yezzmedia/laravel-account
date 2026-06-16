@props(['title' => null, 'subtitle' => null])

@php
    $hasMeta = isset($subtitle) || isset($badges);
@endphp

<div {{ $attributes->merge(['class' => 'border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900']) }}>
    <div class="bg-gradient-to-r from-blue-50 via-indigo-50 to-purple-50 px-6 py-8 dark:from-blue-950/30 dark:via-indigo-950/30 dark:to-purple-950/30 border-b border-gray-200 dark:border-gray-700">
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
                </div>
            </div>
            @isset($actions)
                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    {{ $actions }}
                </div>
            @endisset
        </div>
        @if ($hasMeta)
            <div class="mt-4 border-t border-gray-100 pt-4 dark:border-gray-800">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                    <div class="flex-1 min-w-0">
                        @if (isset($subtitle))
                            <p class="text-xs text-gray-400 dark:text-gray-500 leading-relaxed border-l-2 border-blue-300 dark:border-blue-700 pl-3">
                                {{ $subtitle }}
                            </p>
                        @endif
                    </div>
                    @isset($badges)
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            {{ $badges }}
                        </div>
                    @endisset
                </div>
            </div>
        @endif
    </div>
    {{ $slot ?? '' }}
</div>
