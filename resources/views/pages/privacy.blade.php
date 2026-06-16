@php
    $export = $pageData['dataExport'] ?? [];
    $deletion = $pageData['accountDeletion'] ?? [];
    $exports = $pageData['exports'] ?? [];
    $exportEnabled = (bool) ($export['enabled'] ?? false);
    $deletionEnabled = (bool) ($deletion['enabled'] ?? false);
    $hasExports = count($exports) > 0;
@endphp

<div class="space-y-6">
    {{-- Privacy Hero --}}
    <x-account::page-header
        :title="$pageTitle ?? __('account::pages.privacy.title')"
        :subtitle="$pageDescription ?? __('account::pages.privacy.description')"
        color="emerald"
    >
        <x-slot:icon>
            <x-account::icon name="eye" class="h-5 w-5" />
        </x-slot:icon>
        <x-slot:badges>
            <x-account::badge :class="$exportEnabled ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400'">
                <x-account::icon name="download" class="mr-1 h-3 w-3" />
                {{ $exportEnabled ? __('account::privacy.export_enabled') : __('account::privacy.export_disabled') }}
            </x-account::badge>
            <x-account::badge :class="$deletionEnabled ? 'bg-rose-50 text-rose-700 dark:bg-rose-900/30 dark:text-rose-400' : 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400'">
                <x-account::icon name="trash" class="mr-1 h-3 w-3" />
                {{ $deletionEnabled ? __('account::privacy.deletion_enabled') : __('account::privacy.deletion_disabled') }}
            </x-account::badge>
        </x-slot:badges>
    </x-account::page-header>

    {{-- Data Export + Export History --}}
    @if ($exportEnabled)
        <div class="border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="divide-y divide-gray-200 dark:divide-gray-800">
                <div class="p-4 sm:p-6">
                    <div class="flex items-center gap-2 mb-4">
                        <span class="w-1 h-4 bg-emerald-400"></span>
                        <h2 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            {{ __('account::privacy.data_export_section') }}
                        </h2>
                    </div>
                    @if (! empty($export['note'] ?? null))
                        <p class="text-xs text-gray-400 dark:text-gray-500 leading-relaxed mb-4">
                            {{ $export['note'] }}
                        </p>
                    @endif

                    @if (! empty($export['formats'] ?? []))
                        <div class="flex flex-wrap gap-2 mb-4">
                            @foreach ($export['formats'] ?? [] as $format)
                                <x-account::badge class="bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                    <x-account::icon name="file" class="mr-1 h-3 w-3" />
                                    {{ strtoupper($format) }}
                                </x-account::badge>
                            @endforeach
                        </div>
                    @endif

                    <button wire:click="requestExport" wire:loading.attr="disabled"
                        wire:confirm="{{ __('account::privacy.export_heading') }}"
                        class="px-4 py-2 bg-white dark:bg-gray-800 border border-emerald-300 dark:border-emerald-700 text-emerald-700 dark:text-emerald-300 text-sm font-medium hover:bg-emerald-50 dark:hover:bg-emerald-900/20 transition disabled:opacity-50 disabled:cursor-not-allowed">
                        <x-account::icon name="download" class="h-4 w-4 inline-block mr-1.5" />
                        {{ __('account::privacy.request_export') }}
                    </button>
                </div>

                @if ($hasExports)
                    <div class="p-4 sm:p-6">
                        <div class="flex items-center gap-2 mb-4">
                            <span class="w-1 h-4 bg-gray-300 dark:bg-gray-600"></span>
                            <h2 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                {{ __('account::privacy.export_history') }}
                            </h2>
                            <span class="text-xs text-gray-400 dark:text-gray-500">({{ count($exports) }})</span>
                        </div>

                        <div class="space-y-1">
                            @foreach ($exports as $item)
                                @php
                                    $statusColor = match ($item['status']) {
                                        'completed' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400',
                                        'pending' => 'bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',
                                        'failed' => 'bg-red-50 text-red-700 dark:bg-red-900/30 dark:text-red-400',
                                        default => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
                                    };
                                    $size = $item['file_size'];
                                    $sizeLabel = $size !== null
                                        ? ($size > 1048576 ? round($size / 1048576, 1).' MB' : round($size / 1024, 1).' KB')
                                        : '—';
                                @endphp
                                <div class="flex items-center justify-between gap-3 px-3 py-3 border-l-2 border-transparent hover:border-emerald-300 dark:hover:border-emerald-700 hover:bg-emerald-50/60 dark:hover:bg-emerald-900/10 transition">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <x-account::badge :class="$statusColor">
                                            {{ ucfirst($item['status']) }}
                                        </x-account::badge>
                                        <div class="min-w-0">
                                            <div class="text-sm font-medium text-gray-900 dark:text-white">
                                                {{ strtoupper($item['format']) }} export
                                            </div>
                                            <div class="text-xs text-gray-500 dark:text-gray-400">
                                                {{ \Carbon\Carbon::parse($item['requested_at'])->diffForHumans() }}
                                                @if ($sizeLabel !== '—')
                                                    &middot; {{ $sizeLabel }}
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                    @if ($item['status'] === 'completed' && ! empty($item['file_path']))
                                        <button type="button"
                                            wire:click="downloadExport({{ $item['id'] }})"
                                            class="inline-flex items-center gap-1 border border-gray-300 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700"
                                        >
                                            <x-account::icon name="download" class="h-3.5 w-3.5" />
                                            {{ __('account::privacy.download') }}
                                        </button>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- Account Deletion --}}
    @if ($deletionEnabled)
        <div class="border border-rose-200 bg-white shadow-sm dark:border-rose-900/50 dark:bg-gray-900">
            <div class="relative">
                <div class="absolute top-0 left-0 w-1 h-full bg-rose-500"></div>
                <div class="pl-6 pr-6 pt-6 pb-5">
                    <div class="flex items-start gap-4">
                        <span class="flex-shrink-0 w-10 h-10 bg-rose-100 dark:bg-rose-900/50 flex items-center justify-center">
                            <x-account::icon name="alert-circle" class="h-5 w-5 text-rose-600 dark:text-rose-400" />
                        </span>
                        <div class="flex-1 min-w-0">
                            <h2 class="text-lg font-semibold text-rose-800 dark:text-rose-300">
                                {{ __('account::privacy.danger_zone') }}
                            </h2>
                            <p class="mt-2 text-xs text-rose-600 dark:text-rose-400 leading-relaxed border-l-2 border-rose-300 dark:border-rose-700 pl-3">
                                {{ __('account::privacy.danger_zone_desc') }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="border-t border-rose-200 dark:border-rose-900/50 p-4 sm:p-6">
                <button type="button"
                    wire:click="requestDeletion"
                    wire:confirm="{{ __('account::privacy.delete_my_account') }}?"
                    wire:loading.attr="disabled"
                    class="px-4 py-2 bg-white dark:bg-gray-800 border border-rose-300 dark:border-rose-700 text-rose-700 dark:text-rose-300 text-sm font-medium hover:bg-rose-50 dark:hover:bg-rose-900/20 transition disabled:opacity-50 disabled:cursor-not-allowed">
                    <x-account::icon name="trash" class="h-4 w-4 inline-block mr-1.5" />
                    {{ __('account::privacy.delete_my_account') }}
                </button>
            </div>
        </div>
    @endif
</div>
