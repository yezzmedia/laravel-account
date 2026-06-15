@php
    use YezzMedia\Account\Support\ActivityManager;

    $items = $pageData['items'] ?? [];
    $grouped = $pageData['grouped'] ?? [];
    $counts = $pageData['counts'] ?? [];
    $total = (int) ($pageData['total'] ?? 0);
    $currentPage = (int) ($pageData['currentPage'] ?? 1);
    $totalPages = (int) ($pageData['totalPages'] ?? 1);
    $perPage = (int) ($pageData['perPage'] ?? 10);
    $activeCategory = $pageData['activeCategory'] ?? null;

    $catIcons = ActivityManager::CATEGORY_ICONS;
    $catColors = ActivityManager::CATEGORY_COLORS;
    $catLabels = ActivityManager::CATEGORY_LABELS;

    $badgeClass = function (string $cat): string {
        return match ($cat) {
            'security' => 'bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',
            'access' => 'bg-indigo-50 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-400',
            'connected_account' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400',
            'api_token' => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
            'notifications' => 'bg-purple-50 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400',
            'devices' => 'bg-sky-50 text-sky-700 dark:bg-sky-900/30 dark:text-sky-400',
            'ops' => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
            default => 'bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400',
        };
    };
@endphp

<div class="space-y-6">
    {{-- Activity Hero --}}
    <x-account::page-header
        :title="$pageTitle ?? __('account.pages.activity.title')"
        :subtitle="$pageDescription ?? __('account.pages.activity.description')"
        color="blue"
    >
        <x-slot:icon>
            <x-account::icon name="activity" class="h-5 w-5" />
        </x-slot:icon>
        <x-slot:badges>
            <x-account::badge class="bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400">
                <x-account::icon name="activity" class="mr-1 h-3 w-3" />
{{ $total }} {{ $total === 1 ? __('account.activity.entry') : __('account.activity.entries') }}
            </x-account::badge>
        </x-slot:badges>

        @if (count($counts) > 0)
            <x-slot:meta>
                <div class="flex flex-wrap items-center gap-1.5">
                    @foreach ($counts as $cat => $count)
                        <x-account::badge :class="$badgeClass($cat)">
                            <x-account::icon :name="$catIcons[$cat] ?? 'activity'" class="mr-1 h-3 w-3" />
                            {{ $count }} {{ $catLabels[$cat] ?? $cat }}
                        </x-account::badge>
                    @endforeach
                </div>
            </x-slot:meta>
        @endif
    </x-account::page-header>

    {{-- Category Filter --}}
    @if (count($counts) > 0)
        <div class="flex flex-wrap items-center gap-1.5">
            <button wire:click="filterByCategory(null)"
                class="inline-flex items-center rounded-lg px-2.5 py-1 text-xs font-medium transition-colors
                    {{ $activeCategory === null
                        ? 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400 ring-2 ring-offset-1 ring-offset-white dark:ring-offset-gray-900'
                        : 'bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-gray-700' }}">
                {{ __('account.activity.all_categories') }} ({{ count($items) }})
            </button>
            @foreach ($counts as $cat => $cnt)
                <button wire:click="filterByCategory('{{ $cat }}')"
                    class="inline-flex items-center rounded-lg px-2.5 py-1 text-xs font-medium transition-colors {{ $badgeClass($cat) }}
                        {{ $activeCategory === $cat ? 'ring-2 ring-offset-1 ring-offset-white dark:ring-offset-gray-900' : 'opacity-70 hover:opacity-100' }}">
                    <x-account::icon :name="$catIcons[$cat] ?? 'activity'" class="mr-1 h-3 w-3" />
                    {{ $cnt }} {{ $catLabels[$cat] ?? $cat }}
                </button>
            @endforeach
        </div>
    @endif

    {{-- Activity Timeline --}}
    <x-account::account-card>
        <div class="p-4 sm:p-6">
            <x-account::section-header title="{{ __('account.activity.timeline') }}" description="{{ $total }} {{ $total === 1 ? __('account.activity.entry') : __('account.activity.entries') }}" />

            @forelse ($grouped as $dateLabel => $entries)
                <div class="mt-4 flex items-center gap-2 first:mt-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">{{ $dateLabel }}</span>
                    <span class="h-px flex-1 bg-gray-200 dark:bg-gray-700"></span>
                    <span class="text-xs text-gray-400">{{ count($entries) }}</span>
                </div>

                @foreach ($entries as $item)
                    @php
                        $cat = (string) ($item['category'] ?? 'account');
                    @endphp
                    <div class="mt-3 flex items-start justify-between gap-3">
                        <div class="flex min-w-0 items-start gap-3">
                            <x-account::icon-tile :icon="$catIcons[$cat] ?? 'activity'" :color="$catColors[$cat] ?? 'gray'" />
                            <div class="min-w-0">
                                <div class="truncate text-sm font-medium text-gray-900 dark:text-white">{{ $item['title'] ?? __('account.activity.unknown') }}</div>
                                <div class="mt-0.5 truncate text-xs text-gray-500 dark:text-gray-400">
                                    {{ $item['detail'] ?? '' }}@if (! empty($item['detail']) && ! empty($item['meta'])) · @endif{{ $item['meta'] ?? '' }}
                                </div>
                            </div>
                        </div>
                        <x-account::badge :class="$badgeClass($cat)">
                            {{ $catLabels[$cat] ?? $cat }}
                        </x-account::badge>
                    </div>
                @endforeach
            @empty
                <div class="mt-4">
                    <x-account::empty-state
                        :title="$activeCategory !== null ? __('account.activity.no_category_activity', ['category' => $catLabels[$activeCategory] ?? $activeCategory]) : __('account.empty.activity.title')"
                        description="{{ $activeCategory !== null ? __('account.activity.no_entries_category') : __('account.empty.activity.description') }}"
                    >
                        <x-slot:icon>
                            <x-account::icon name="activity" class="h-8 w-8" />
                        </x-slot:icon>
                    </x-account::empty-state>
                </div>
            @endforelse

            {{-- Pagination --}}
            @if ($totalPages > 1)
                <div class="mt-6 flex items-center justify-between border-t border-gray-100 pt-4 dark:border-gray-800">
                    <div class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                        <span>{{ __('account.activity.show') }}</span>
                        <select wire:model.live="perPage"
                            class="rounded-md border-gray-200 text-xs dark:border-gray-700 dark:bg-gray-800">
                            <option value="10">10</option>
                            <option value="20">20</option>
                            <option value="50">50</option>
                        </select>
                        <span>{{ __('account.activity.per_page') }}</span>
                    </div>
                    <div class="flex items-center gap-1">
                        @if ($currentPage > 1)
                            <button wire:click="goToPage(1)"
                                class="inline-flex items-center rounded-lg px-2 py-1 text-xs font-medium text-gray-600 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-800">
                                {{ __('account.activity.first') }}
                            </button>
                            <button wire:click="goToPage({{ $currentPage - 1 }})"
                                class="inline-flex items-center rounded-lg p-1 text-gray-600 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-800">
                                <x-account::icon name="chevron-left" class="h-3.5 w-3.5" />
                            </button>
                        @endif
                        <span class="px-2 text-xs text-gray-500 dark:text-gray-400">
                            {{ __('account.activity.page_of', ['current' => $currentPage, 'total' => $totalPages]) }}
                        </span>
                        @if ($currentPage < $totalPages)
                            <button wire:click="goToPage({{ $currentPage + 1 }})"
                                class="inline-flex items-center rounded-lg p-1 text-gray-600 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-800">
                                <x-account::icon name="chevron-right" class="h-3.5 w-3.5" />
                            </button>
                            <button wire:click="goToPage({{ $totalPages }})"
                                class="inline-flex items-center rounded-lg px-2 py-1 text-xs font-medium text-gray-600 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-800">
                                {{ __('account.activity.last') }}
                            </button>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </x-account::account-card>
</div>
