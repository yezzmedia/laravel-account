@php
    $export = $pageData['dataExport'] ?? [];
    $deletion = $pageData['accountDeletion'] ?? [];
    $exports = $pageData['exports'] ?? [];
    $exportEnabled = (bool) ($export['enabled'] ?? false);
    $deletionEnabled = (bool) ($deletion['enabled'] ?? false);
    $hasCompleted = collect($exports)->firstWhere('status', 'completed');
@endphp

<div class="space-y-6">
    {{-- Privacy Hero --}}
    <x-account::page-header
        :title="$pageTitle ?? __('account.pages.privacy.title')"
        :subtitle="$pageDescription ?? __('account.pages.privacy.description')"
        color="emerald"
    >
        <x-slot:icon>
            <x-account::icon name="eye" class="h-5 w-5" />
        </x-slot:icon>
        <x-slot:badges>
            <x-account::badge :class="$exportEnabled ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400'">
                <x-account::icon name="download" class="mr-1 h-3 w-3" />
                {{ $exportEnabled ? __('account.privacy.export_enabled') : __('account.privacy.export_disabled') }}
            </x-account::badge>
            <x-account::badge :class="$deletionEnabled ? 'bg-rose-50 text-rose-700 dark:bg-rose-900/30 dark:text-rose-400' : 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400'">
                <x-account::icon name="trash" class="mr-1 h-3 w-3" />
                {{ $deletionEnabled ? __('account.privacy.deletion_enabled') : __('account.privacy.deletion_disabled') }}
            </x-account::badge>
            @if ($hasCompleted)
                <x-account::badge class="bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400">
                    <x-account::icon name="download" class="mr-1 h-3 w-3" />
                    {{ count($exports) }} {{ count($exports) === 1 ? __('account.privacy.export') : __('account.privacy.exports') }}
                </x-account::badge>
            @endif
        </x-slot:badges>
    </x-account::page-header>

    {{-- Data Export --}}
    @if ($exportEnabled)
        <x-account::account-card>
            <div class="p-4 sm:p-6">
                <div class="flex items-center justify-between">
                    <x-account::section-header title="{{ __('account.privacy.data_export_section') }}" :description="$export['note'] ?? ''" />
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50 dark:bg-blue-900/20">
                        <x-account::icon name="download" class="h-5 w-5 text-blue-500" />
                    </div>
                </div>

                <div class="mt-4 space-y-3">
                    <div class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">{{ __('account.privacy.available_formats') }}</div>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($export['formats'] ?? [] as $format)
                            <x-account::badge class="bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                <x-account::icon name="file" class="mr-1 h-3 w-3" />
                                {{ strtoupper($format) }}
                            </x-account::badge>
                        @endforeach
                    </div>
                </div>

                <div class="mt-4">
                    {{ $this->requestExportAction }}
                </div>
            </div>
        </x-account::account-card>
    @endif

    {{-- Export History --}}
    @if ($exportEnabled && count($exports) > 0)
        <x-account::account-card>
            <div class="p-4 sm:p-6">
                <x-account::section-header title="{{ __('account.privacy.export_history') }}" :description="__('account.privacy.export_history_desc', ['count' => count($exports)])" />

                <div class="mt-4 space-y-2">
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
                                ? ($size > 1048576 ? round($size / 1048576, 1) . ' MB' : round($size / 1024, 1) . ' KB')
                                : '—';
                        @endphp
                        <div class="flex items-center justify-between gap-3 rounded-lg p-3 transition hover:bg-gray-50 dark:hover:bg-gray-800/50">
                            <div class="flex items-center gap-3 min-w-0">
                                <x-account::badge :class="$statusColor">
                                    {{ ucfirst($item['status']) }}
                                </x-account::badge>
                                <div class="min-w-0">
                                    <div class="truncate text-sm font-medium text-gray-900 dark:text-white">
                                        {{ strtoupper($item['format']) }} export
                                    </div>
                                    <div class="truncate text-xs text-gray-500 dark:text-gray-400">
                                        {{ \Carbon\Carbon::parse($item['requested_at'])->diffForHumans() }}
                                        @if ($sizeLabel !== '—')
                                            &middot; {{ $sizeLabel }}
                                        @endif
                                    </div>
                                </div>
                            </div>
                            @if ($item['status'] === 'completed' && ! empty($item['file_path']))
                                <button
                                    type="button"
                                    wire:click="downloadExport({{ $item['id'] }})"
                                    class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-medium text-blue-600 transition hover:bg-blue-50 dark:text-blue-400 dark:hover:bg-blue-950/30"
                                >
                                    <x-account::icon name="download" class="h-3.5 w-3.5" />
                                    {{ __('account.privacy.download') }}
                                </button>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </x-account::account-card>
    @endif

    {{-- Account Deletion --}}
    @if ($deletionEnabled)
        <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 dark:border-rose-900/50 dark:bg-rose-900/20 sm:p-6">
            <div class="flex items-start gap-3">
                <x-account::icon name="alert-circle" class="mt-0.5 h-5 w-5 shrink-0 text-rose-500" />
                <div>
                    <p class="text-sm font-medium text-rose-800 dark:text-rose-300">{{ __('account.privacy.danger_zone') }}</p>
                    <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">
                        {{ __('account.privacy.danger_zone_desc') }}
                    </p>
                </div>
            </div>
        </div>

        {{ $this->form }}
    @endif
</div>
