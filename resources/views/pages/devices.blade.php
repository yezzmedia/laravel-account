@php
    $driverName = $pageData['driver']['name'] ?? 'unknown';
    $supportsInv = (bool) ($pageData['driver']['supports_inventory'] ?? false);
    $current = $pageData['currentSession'] ?? null;
    $others = $pageData['otherSessions'] ?? [];
    $stats = $pageData['stats'] ?? [];
    $total = (int) ($stats['total'] ?? 0);
    $othersCount = (int) ($stats['others'] ?? 0);

    $deviceIcon = function (string $device): string {
        $d = mb_strtolower($device);
        return match (true) {
            str_contains($d, 'mobile'), str_contains($d, 'phone') => 'smartphone',
            str_contains($d, 'tablet') => 'tablet',
            str_contains($d, 'bot') => 'bug',
            default => 'monitor',
        };
    };
@endphp

<div class="space-y-6">
    {{-- Devices Hero --}}
    <x-account::page-header
        :title="$pageTitle ?? __('account::pages.devices.title')"
        :subtitle="$pageDescription ?? __('account::pages.devices.description')"
        color="blue"
    >
        <x-slot:icon>
            <x-account::icon name="monitor" class="h-5 w-5" />
        </x-slot:icon>
        <x-slot:badges>
            <x-account::badge class="bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400">
                <x-account::icon name="monitor" class="mr-1 h-3 w-3" />
                {{ $total }} {{ $total === 1 ? __('account::devices.session') : __('account::devices.sessions') }}
            </x-account::badge>
            @if ($supportsInv && $othersCount > 0)
                <x-account::badge class="bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400">
                    <x-account::icon name="smartphone" class="mr-1 h-3 w-3" />
                    {{ $othersCount }} {{ $othersCount === 1 ? __('account::devices.other_device') : __('account::devices.other_devices') }}
                </x-account::badge>
            @endif
            @if ($current)
                <x-account::badge class="bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400">
                    <x-account::icon :name="$deviceIcon($current['device'] ?? '')" class="mr-1 h-3 w-3" />
                    {{ $current['browser'] ?? 'Unknown' }}
                </x-account::badge>
                <x-account::badge class="bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                    <x-account::icon name="globe" class="mr-1 h-3 w-3" />
                    {{ $current['country'] ?? '—' }}
                </x-account::badge>
            @endif
        </x-slot:badges>
    </x-account::page-header>

    {{-- Driver Notice --}}
    @if (! $supportsInv)
        <div class="border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="p-4 sm:p-6">
                <div class="flex items-start gap-3 p-3 bg-amber-50/60 dark:bg-amber-900/10 border-l-2 border-amber-400">
                    <span class="flex-shrink-0 w-8 h-8 bg-amber-100 dark:bg-amber-900/50 flex items-center justify-center">
                        <x-account::icon name="info" class="h-4 w-4 text-amber-600 dark:text-amber-400" />
                    </span>
                    <div>
                        <p class="text-sm font-medium text-gray-900 dark:text-white">{{ __('account::devices.limited_driver_title') }}</p>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            {{ __('account::devices.limited_driver_body', ['driver' => $driverName]) }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Quick Stats --}}
    @if ($supportsInv)
        <div class="grid gap-4 sm:grid-cols-2">
            <x-account::stat-card :label="__('account::devices.active_sessions')" :value="(string) $total" color="text-blue-600 dark:text-blue-400" />
            <x-account::stat-card :label="__('account::devices.other_count')" :value="(string) $othersCount" :color="$othersCount > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400'" />
        </div>
    @endif

    {{-- Sessions Card --}}
    <div class="border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
        <div class="divide-y divide-gray-200 dark:divide-gray-800">

            {{-- Current Device --}}
            @if ($current)
                <div class="p-4 sm:p-6">
                    <div class="flex items-center gap-2 mb-4">
                        <span class="w-1 h-4 bg-blue-400"></span>
                        <h2 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            {{ __('account::devices.this_device') }}
                        </h2>
                        <x-account::badge class="bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400">
                            <span class="mr-1.5 inline-block h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                            {{ __('account::ui.active') }}
                        </x-account::badge>
                    </div>

                    <div class="flex flex-wrap items-center gap-3 p-3 bg-blue-50/60 dark:bg-blue-900/10 border-l-2 border-blue-400">
                        <span class="flex-shrink-0 w-8 h-8 bg-blue-100 dark:bg-blue-900/50 flex items-center justify-center">
                            <x-account::icon :name="$deviceIcon($current['device'] ?? '')" class="h-4 w-4 text-blue-600 dark:text-blue-400" />
                        </span>
                        <div class="flex-1 min-w-0">
                            <div class="text-sm font-semibold text-gray-900 dark:text-white">
                                {{ $current['browser'] ?? __('account::devices.unknown') }} on {{ $current['platform'] ?? __('account::devices.unknown') }}
                            </div>
                            <div class="text-xs text-gray-500 dark:text-gray-400">
                                {{ $current['device'] ?? '' }} · {{ $current['country'] ?? '—' }} · {{ $current['last_active'] ?? '' }}
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 grid gap-3 sm:grid-cols-3">
                        <x-account::status-tile :label="__('account::devices.ip_address')" :value="$current['ip'] ?? '—'" />
                        <x-account::status-tile :label="__('account::devices.location')" :value="$current['country'] ?? '—'" />
                        <x-account::status-tile :label="__('account::devices.last_activity')" :value="$current['last_active'] ?? '—'" />
                    </div>
                </div>
            @endif

            {{-- Other Devices --}}
            @if ($supportsInv)
                <div class="p-4 sm:p-6">
                    <div class="flex items-center gap-2 mb-4">
                        <span class="w-1 h-4 bg-gray-300 dark:bg-gray-600"></span>
                        <h2 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            {{ __('account::devices.other_devices_section') }}
                        </h2>
                        <span class="text-xs text-gray-400 dark:text-gray-500">({{ $othersCount }})</span>
                    </div>

                    @forelse ($others as $session)
                        <div class="flex items-center justify-between gap-3 px-3 py-3 border-l-2 border-transparent hover:border-blue-300 dark:hover:border-blue-700 hover:bg-blue-50/60 dark:hover:bg-blue-900/10 transition first:mt-0">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="flex-shrink-0 w-8 h-8 bg-gray-50 dark:bg-gray-800 flex items-center justify-center">
                                    <x-account::icon :name="$deviceIcon($session['device'] ?? '')" class="h-4 w-4 text-gray-400 dark:text-gray-500" />
                                </span>
                                <div class="min-w-0">
                                    <div class="text-sm font-medium text-gray-900 dark:text-white truncate">
                                        {{ $session['browser'] ?? __('account::devices.unknown') }} — {{ $session['platform'] ?? __('account::devices.unknown') }}
                                    </div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400 truncate">
                                        {{ $session['device'] ?? '' }} · {{ $session['country'] ?? '' }} · {{ $session['last_active'] ?? '' }}
                                    </div>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <span class="font-mono text-xs text-gray-500 dark:text-gray-400 hidden sm:inline">{{ $session['ip'] ?? '' }}</span>
                                <button
                                    type="button"
                                    wire:click="terminateSession('{{ $session['id'] }}')"
                                    wire:confirm="{{ __('account::devices.terminate_confirm') }}"
                                    class="inline-flex items-center justify-center p-1.5 border border-gray-300 bg-white text-gray-400 hover:bg-red-50 hover:text-red-600 hover:border-red-300 dark:border-gray-600 dark:bg-gray-800 dark:hover:bg-red-900/20 dark:hover:text-red-400"
                                    aria-label="{{ __('account::devices.terminate_session') }}"
                                >
                                    <x-account::icon name="x" class="h-4 w-4" />
                                </button>
                            </div>
                        </div>
                    @empty
                        <div class="mt-4">
                            <x-account::empty-state
                                title="{{ __('account::empty.devices.title') }}"
                                description="{{ __('account::empty.devices.description') }}"
                            >
                                <x-slot:icon>
                                    <x-account::icon name="monitor" class="h-8 w-8" />
                                </x-slot:icon>
                            </x-account::empty-state>
                        </div>
                    @endforelse
                </div>
            @endif

            {{-- Log Out Other Devices --}}
            @if ($supportsInv && $othersCount > 0)
                <div class="p-4 sm:p-6">
                    <div class="flex items-center gap-2 mb-4">
                        <span class="w-1 h-4 bg-amber-400"></span>
                        <h2 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            {{ __('account::devices.log_out_section') }}
                        </h2>
                    </div>
                    <p class="text-xs text-gray-400 dark:text-gray-500 leading-relaxed mb-4">
                        {{ __('account::devices.log_out_section_desc') }}
                    </p>
                    <button type="button"
                        wire:click="logoutOtherDevices"
                        wire:confirm="{{ __('account::devices.terminate_confirm') }}"
                        wire:loading.attr="disabled"
                        class="px-4 py-2 bg-white dark:bg-gray-800 border border-amber-300 dark:border-amber-700 text-amber-700 dark:text-amber-300 text-sm font-medium hover:bg-amber-50 dark:hover:bg-amber-900/20 transition disabled:opacity-50 disabled:cursor-not-allowed">
                        {{ __('account::devices.log_out_other') }}
                    </button>
                </div>
            @endif
        </div>
    </div>
</div>
