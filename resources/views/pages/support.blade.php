<div class="space-y-6">
    @php
        $links = $pageData['links'] ?? [];
    @endphp

    {{-- Support Hero --}}
    <x-account::page-header
        :title="$pageTitle ?? __('account.pages.support.title')"
        :subtitle="$pageDescription ?? __('account.pages.support.description')"
        color="sky"
    >
        <x-slot:icon>
            <x-account::icon name="help-circle" class="h-5 w-5" />
        </x-slot:icon>
        <x-slot:badges>
            <x-account::badge class="bg-sky-50 text-sky-700 dark:bg-sky-900/30 dark:text-sky-400">
                <x-account::icon name="book" class="mr-1 h-3 w-3" />
                {{ count($links) }} {{ count($links) === 1 ? __('account.support.resource') : __('account.support.resources') }}
            </x-account::badge>
        </x-slot:badges>
    </x-account::page-header>

    {{-- Quick Links --}}
    <x-account::account-card>
        <div class="p-4 sm:p-6">
            <x-account::section-header title="{{ __('account.support.resources_section') }}" description="{{ __('account.support.resources_section_desc') }}" />

            @if (count($links) === 0)
                <p class="mt-4 text-sm text-gray-500 dark:text-gray-400">{{ __('account.support.empty') }}</p>
            @else
                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    @foreach ($links as $link)
                        <a href="{{ $link['url'] }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="group flex items-center gap-3 rounded-lg border border-gray-200 bg-white px-4 py-3 text-sm font-medium text-gray-700 transition hover:border-sky-300 hover:bg-sky-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:border-sky-700 dark:hover:bg-sky-900/20"
                        >
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-gray-50 group-hover:bg-sky-100 dark:bg-gray-800 dark:group-hover:bg-sky-900/30">
                                <x-account::icon :name="$link['icon']" class="h-4 w-4 text-gray-500 group-hover:text-sky-500" />
                            </div>
                            {{ $link['label'] }}
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </x-account::account-card>
</div>
