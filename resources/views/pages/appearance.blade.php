<div class="space-y-6">
    @php
        $themes = $pageData['options']['themes'] ?? [];
        $current = $pageData['theme'] ?? 'system';

        $themePreview = function (string $key): string {
            return match ($key) {
                'light' => 'bg-white border-gray-200',
                'dark' => 'bg-gray-900 border-gray-700',
                default => 'bg-gradient-to-r from-white via-gray-200 to-gray-900 border-gray-300',
            };
        };
    @endphp

    {{-- Page Header --}}
    <x-account::page-header
        :title="$pageTitle ?? __('account.pages.appearance.title')"
        :subtitle="$pageDescription ?? __('account.pages.appearance.description')"
    >
        <x-slot:icon>
            <x-account::icon name="palette" class="h-5 w-5" />
        </x-slot:icon>
        <x-slot:badges>
            <x-account::badge class="bg-indigo-50 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-400">
                <x-account::icon name="palette" class="mr-1 h-3 w-3" />
                {{ __('account.appearance.mode', ['theme' => ucfirst($current)]) }}
            </x-account::badge>
        </x-slot:badges>
    </x-account::page-header>

    {{-- Theme Cards --}}
    <x-account::account-card>
        <div class="p-4 sm:p-6">
            <x-account::section-header title="{{ __('account.appearance.choose_theme') }}" description="{{ __('account.appearance.choose_theme_desc') }}" />

            <div class="mt-4 grid gap-4 sm:grid-cols-3">
                @foreach ($themes as $theme)
                    <button type="button"
                        wire:click="selectTheme('{{ $theme['key'] }}')"
                        wire:loading.attr="disabled"
                        class="group relative flex flex-col items-stretch overflow-hidden rounded-xl border-2 text-left transition focus:outline-none
                            {{ $current === $theme['key'] ? 'border-indigo-500 ring-2 ring-indigo-200 dark:ring-indigo-800' : 'border-gray-200 hover:border-gray-300 dark:border-gray-700 dark:hover:border-gray-600' }}"
                    >
                        <div class="h-24 w-full {{ $themePreview($theme['key']) }} flex items-center justify-center">
                            <x-account::icon :name="$theme['icon']" class="h-6 w-6 {{ $theme['key'] === 'dark' ? 'text-white' : 'text-gray-700' }}" />
                        </div>
                        <div class="flex items-center justify-between bg-white px-3 py-2.5 dark:bg-gray-900">
                            <div class="flex items-center gap-2">
                                <x-account::icon :name="$theme['icon']" class="h-4 w-4 text-gray-500" />
                                <span class="text-sm font-medium text-gray-900 dark:text-white">{{ $theme['label'] }}</span>
                            </div>
                            @if ($current === $theme['key'])
                                <x-account::icon name="check" class="h-4 w-4 text-indigo-500" />
                            @endif
                        </div>
                    </button>
                @endforeach
            </div>
        </div>
    </x-account::account-card>
</div>
