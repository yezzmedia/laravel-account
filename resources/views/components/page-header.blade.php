@props(['title' => null, 'subtitle' => null, 'color' => 'blue'])

@php
    $iconClass = match ($color) {
        'emerald' => 'text-emerald-500 bg-emerald-50 dark:bg-emerald-900/20',
        'amber' => 'text-amber-500 bg-amber-50 dark:bg-amber-900/20',
        'rose' => 'text-rose-500 bg-rose-50 dark:bg-rose-900/20',
        'indigo' => 'text-indigo-500 bg-indigo-50 dark:bg-indigo-900/20',
        'purple' => 'text-purple-500 bg-purple-50 dark:bg-purple-900/20',
        'sky' => 'text-sky-500 bg-sky-50 dark:bg-sky-900/20',
        default => 'text-blue-500 bg-blue-50 dark:bg-blue-900/20',
    };
@endphp

<div {{ $attributes->merge(['class' => 'overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900']) }}>
    <div class="p-4 sm:p-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="flex min-w-0 flex-1 items-start gap-3">
                @isset($icon)
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg {{ $iconClass }}">
                        {{ $icon }}
                    </div>
                @endisset
                <div class="min-w-0 flex-1">
                    @if (isset($title))
                        <h1 class="truncate text-xl font-semibold text-gray-900 dark:text-white">{{ $title }}</h1>
                    @endif
                    @if (isset($subtitle))
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $subtitle }}</p>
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
        @isset($meta)
            <div class="mt-4 border-t border-gray-100 pt-4 dark:border-gray-800">
                {{ $meta }}
            </div>
        @endisset
    </div>
</div>
