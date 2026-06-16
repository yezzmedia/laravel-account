<div class="space-y-6">
    @php
        $links = $pageData['links'] ?? [];
    @endphp

    {{-- Support Hero --}}
    <div class="border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
        <div class="p-4 sm:p-6 border-b border-gray-200 dark:border-gray-700">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="flex min-w-0 flex-1 items-start gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center text-sky-600 bg-sky-50 dark:bg-sky-900/20">
                        <x-account::icon name="help-circle" class="h-5 w-5" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <h1 class="truncate text-xl font-semibold text-gray-900 dark:text-white">
                            {{ $pageTitle ?? __('account::pages.support.title') }}
                        </h1>
                    </div>
                </div>
            </div>
            <div class="mt-4 border-t border-gray-100 pt-4 dark:border-gray-800">
                <p class="text-xs text-gray-400 dark:text-gray-500 leading-relaxed border-l-2 border-sky-300 dark:border-sky-700 pl-3">
                    {{ $pageDescription ?? __('account::pages.support.description') }}
                </p>
            </div>
        </div>
    </div>

    {{-- Quick Links --}}
    <div class="border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
        <div class="divide-y divide-gray-200 dark:divide-gray-800">
            <div class="p-4 sm:p-6">
                <div class="flex items-center gap-2">
                    <span class="w-1 h-4 bg-sky-400"></span>
                    <h2 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                        {{ __('account::support.resources_section') }}
                    </h2>
                </div>
                @if (! empty($links))
                    <p class="mt-2 text-xs text-gray-400 dark:text-gray-500 leading-relaxed">
                        {{ __('account::support.resources_section_desc') }}
                    </p>
                @endif
            </div>

            @if (count($links) === 0)
                <div class="p-4 sm:p-6">
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('account::support.empty') }}</p>
                </div>
            @else
                @foreach ($links as $link)
                    <a href="{{ $link['url'] }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="flex items-center gap-3 px-4 py-3 sm:px-6 sm:py-4 border-l-2 border-transparent hover:border-sky-400 hover:bg-sky-50/60 dark:hover:bg-sky-900/10 transition"
                    >
                        <span class="flex-shrink-0 w-8 h-8 bg-sky-100 dark:bg-sky-900/50 flex items-center justify-center">
                            <x-account::icon :name="$link['icon']" class="h-4 w-4 text-sky-600 dark:text-sky-400" />
                        </span>
                        <span class="flex-1 text-sm font-medium text-gray-900 dark:text-white">
                            {{ $link['label'] }}
                        </span>
                        <x-account::icon name="arrow-right" class="h-4 w-4 text-gray-400 dark:text-gray-500" />
                    </a>
                @endforeach
            @endif
        </div>
    </div>
</div>
