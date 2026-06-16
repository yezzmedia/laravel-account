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

    $filterBorder = function (string $cat, bool $active): string {
        $color = match ($cat) {
            'security' => 'border-amber-300 dark:border-amber-700',
            'access' => 'border-indigo-300 dark:border-indigo-700',
            'connected_account' => 'border-emerald-300 dark:border-emerald-700',
            default => 'border-blue-300 dark:border-blue-700',
        };
        return $active ? "{$color} opacity-100" : 'border-gray-300 dark:border-gray-600';
    };
@endphp

<div class="space-y-6">
    {{-- Activity Hero --}}
    <x-account::page-header
        :title="$pageTitle ?? __('account::pages.activity.title')"
        :subtitle="$pageDescription ?? __('account::pages.activity.description')"
        color="blue"
    >
        <x-slot:icon>
            <x-account::icon name="activity" class="h-5 w-5" />
        </x-slot:icon>
        <x-slot:badges>
            <x-account::badge class="bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400">
                <x-account::icon name="activity" class="mr-1 h-3 w-3" />
{{ $total }} {{ $total === 1 ? __('account::activity.entry') : __('account::activity.entries') }}
            </x-account::badge>
            @if (count($counts) > 0)
                @foreach ($counts as $cat => $count)
                    <x-account::badge :class="$badgeClass($cat)">
                        <x-account::icon :name="$catIcons[$cat] ?? 'activity'" class="mr-1 h-3 w-3" />
                        {{ $count }} {{ $catLabels[$cat] ?? $cat }}
                    </x-account::badge>
                @endforeach
            @endif
        </x-slot:badges>
    </x-account::page-header>

    {{-- Category Filter --}}
    @if (count($counts) > 0)
        <div class="flex flex-wrap items-center gap-1.5">
            <button wire:click="filterByCategory(null)"
                class="inline-flex items-center px-2.5 py-1 text-xs font-medium border transition
                    {{ $activeCategory === null
                        ? 'border-blue-300 bg-blue-50 text-blue-700 dark:border-blue-700 dark:bg-blue-900/20 dark:text-blue-400'
                        : 'border-gray-300 bg-white text-gray-600 hover:bg-gray-50 hover:border-gray-400 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-gray-700' }}">
                {{ __('account::activity.all_categories') }} ({{ count($items) }})
            </button>
            @foreach ($counts as $cat => $cnt)
                <button wire:click="filterByCategory('{{ $cat }}')"
                    class="inline-flex items-center px-2.5 py-1 text-xs font-medium border transition
                        {{ $activeCategory === $cat
                            ? 'border-blue-300 bg-blue-50 text-blue-700 dark:border-blue-700 dark:bg-blue-900/20 dark:text-blue-400'
                            : 'border-gray-300 bg-white text-gray-600 hover:bg-gray-50 hover:border-gray-400 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-gray-700' }}">
                    <x-account::icon :name="$catIcons[$cat] ?? 'activity'" class="mr-1 h-3 w-3" />
                    {{ $cnt }} {{ $catLabels[$cat] ?? $cat }}
                </button>
            @endforeach
        </div>
    @endif

    {{-- Activity Timeline --}}
    <div class="border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
        <div class="p-4 sm:p-6">
            <div class="flex items-center gap-2 mb-4">
                <span class="w-1 h-4 bg-blue-400"></span>
                <h2 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                    {{ __('account::activity.timeline') }}
                </h2>
                <span class="text-xs text-gray-400 dark:text-gray-500">({{ $total }})</span>
            </div>

            @forelse ($grouped as $dateLabel => $entries)
                <div class="flex items-center gap-2 mb-3">
                    <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">{{ $dateLabel }}</span>
                    <span class="h-px flex-1 bg-gray-200 dark:bg-gray-700"></span>
                    <span class="text-xs text-gray-400">{{ count($entries) }}</span>
                </div>

                <div class="space-y-1 mb-4">
                    @foreach ($entries as $item)
                        @php
                            $cat = (string) ($item['category'] ?? 'account');
                        @endphp
                        <div class="flex items-start justify-between gap-3 px-3 py-3 border-l-2 border-transparent hover:border-blue-300 dark:hover:border-blue-700 hover:bg-blue-50/60 dark:hover:bg-blue-900/10 transition">
                            <div class="flex min-w-0 items-start gap-3">
                                <span class="flex-shrink-0 w-8 h-8 flex items-center justify-center {{ match ($catColors[$cat] ?? 'gray') {
                                    'amber' => 'bg-amber-50 dark:bg-amber-900/20',
                                    'blue' => 'bg-blue-50 dark:bg-blue-900/20',
                                    'emerald' => 'bg-emerald-50 dark:bg-emerald-900/20',
                                    'indigo' => 'bg-indigo-50 dark:bg-indigo-900/20',
                                    'purple' => 'bg-purple-50 dark:bg-purple-900/20',
                                    'rose' => 'bg-rose-50 dark:bg-rose-900/20',
                                    'sky' => 'bg-sky-50 dark:bg-sky-900/20',
                                    default => 'bg-gray-50 dark:bg-gray-800',
                                } }}">
                                    <x-account::icon :name="$catIcons[$cat] ?? 'activity'" class="h-4 w-4 {{ match ($catColors[$cat] ?? 'gray') {
                                        'amber' => 'text-amber-500',
                                        'blue' => 'text-blue-500',
                                        'emerald' => 'text-emerald-500',
                                        'indigo' => 'text-indigo-500',
                                        'purple' => 'text-purple-500',
                                        'rose' => 'text-rose-500',
                                        'sky' => 'text-sky-500',
                                        default => 'text-gray-400',
                                    } }}" />
                                </span>
                                <div class="min-w-0">
                                    <div class="text-sm font-medium text-gray-900 dark:text-white">{{ $item['title'] ?? __('account::activity.unknown') }}</div>
                                    <div class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                        {{ $item['detail'] ?? '' }}@if (! empty($item['detail']) && ! empty($item['meta'])) · @endif{{ $item['meta'] ?? '' }}
                                    </div>
                                </div>
                            </div>
                            <x-account::badge :class="$badgeClass($cat)">
                                {{ $catLabels[$cat] ?? $cat }}
                            </x-account::badge>
                        </div>
                    @endforeach
                </div>
            @empty
                <div class="mt-4">
                    <x-account::empty-state
                        :title="$activeCategory !== null ? __('account::activity.no_category_activity', ['category' => $catLabels[$activeCategory] ?? $activeCategory]) : __('account::empty.activity.title')"
                        description="{{ $activeCategory !== null ? __('account::activity.no_entries_category') : __('account::empty.activity.description') }}"
                    >
                        <x-slot:icon>
                            <x-account::icon name="activity" class="h-8 w-8" />
                        </x-slot:icon>
                    </x-account::empty-state>
                </div>
            @endforelse

            {{-- Pagination --}}
            @if ($totalPages > 1)
                <div class="flex items-center justify-between border-t border-gray-100 pt-4 dark:border-gray-800">
                    <div class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                        <span>{{ __('account::activity.show') }}</span>
                        <select wire:model.live="perPage"
                            class="border border-gray-200 text-xs dark:border-gray-700 dark:bg-gray-800">
                            <option value="10">10</option>
                            <option value="20">20</option>
                            <option value="50">50</option>
                        </select>
                        <span>{{ __('account::activity.per_page') }}</span>
                    </div>
                    <div class="flex items-center gap-1">
                        @if ($currentPage > 1)
                            <button wire:click="goToPage(1)"
                                class="inline-flex items-center px-2 py-1 text-xs font-medium border border-gray-300 bg-white text-gray-600 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-gray-700">
                                {{ __('account::activity.first') }}
                            </button>
                            <button wire:click="goToPage({{ $currentPage - 1 }})"
                                class="inline-flex items-center p-1 border border-gray-300 bg-white text-gray-600 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-gray-700">
                                <x-account::icon name="chevron-left" class="h-3.5 w-3.5" />
                            </button>
                        @endif
                        <span class="px-2 text-xs text-gray-500 dark:text-gray-400">
                            {{ __('account::activity.page_of', ['current' => $currentPage, 'total' => $totalPages]) }}
                        </span>
                        @if ($currentPage < $totalPages)
                            <button wire:click="goToPage({{ $currentPage + 1 }})"
                                class="inline-flex items-center p-1 border border-gray-300 bg-white text-gray-600 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-gray-700">
                                <x-account::icon name="chevron-right" class="h-3.5 w-3.5" />
                            </button>
                            <button wire:click="goToPage({{ $totalPages }})"
                                class="inline-flex items-center px-2 py-1 text-xs font-medium border border-gray-300 bg-white text-gray-600 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-gray-700">
                                {{ __('account::activity.last') }}
                            </button>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
