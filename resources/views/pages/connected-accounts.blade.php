@php
    $accounts = $pageData['accounts'] ?? [];
    $providers = $pageData['available_providers'] ?? [];
    $linkedCount = count($accounts);
@endphp

<div class="space-y-6">
    {{-- Connected Accounts Hero --}}
    <x-account::page-header
        :title="$pageTitle ?? __('account.pages.connected_accounts.title')"
        :subtitle="$pageDescription ?? __('account.pages.connected_accounts.description')"
        color="emerald"
    >
        <x-slot:icon>
            <x-account::icon name="link" class="h-5 w-5" />
        </x-slot:icon>
        <x-slot:badges>
            <x-account::badge class="bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400">
                <x-account::icon name="link" class="mr-1 h-3 w-3" />
                {{ $linkedCount }} {{ $linkedCount === 1 ? __('account.connected_accounts.account') : __('account.connected_accounts.accounts') }} {{ __('account.connected_accounts.linked') }}
            </x-account::badge>
        </x-slot:badges>

        @if (count($providers) > 0)
            <x-slot:meta>
                <div class="flex flex-wrap items-center gap-1.5">
                    @foreach ($providers as $provider)
                        @php $isLinked = (bool) ($provider['linked'] ?? false); @endphp
                        <x-account::badge :class="$isLinked
                            ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400'
                            : 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400'">
                            <x-account::icon :name="$provider['icon'] ?? 'link'" class="mr-1 h-3 w-3" />
                            {{ $provider['label'] ?? $provider['key'] ?? '' }}
                            @if ($isLinked)
                                <x-account::icon name="check" class="ml-1 h-3 w-3" />
                            @endif
                        </x-account::badge>
                    @endforeach
                </div>
            </x-slot:meta>
        @endif
    </x-account::page-header>

    {{-- Linked Accounts --}}
    @if ($linkedCount > 0)
        <x-account::account-card>
            <div class="p-4 sm:p-6">
                <x-account::section-header title="{{ __('account.connected_accounts.linked_accounts') }}" description="{{ __('account.connected_accounts.linked_accounts_desc') }}" />

                <div class="mt-4 space-y-2">
                    @foreach ($accounts as $accountRow)
                        @php $providerIcon = collect($providers)->firstWhere('key', $accountRow['provider'])['icon'] ?? 'link'; @endphp
                        <div class="flex items-center justify-between rounded-lg border border-gray-100 bg-gray-50 px-3 py-2.5 dark:border-gray-800 dark:bg-gray-800/50">
                            <div class="flex items-center gap-3">
                                <x-account::icon-tile :icon="$providerIcon" color="emerald" />
                                <div>
                                    <div class="text-sm font-medium text-gray-900 dark:text-white">
                                        {{ $accountRow['provider'] ?? 'Unknown' }}
                                    </div>
                                    <div class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                                        @if (! empty($accountRow['nickname']))
                                            <span>{{ $accountRow['nickname'] }}</span>
                                            <span class="text-gray-300 dark:text-gray-600">·</span>
                                        @endif
                                        @if (! empty($accountRow['connected_at']))
                                            <span>{{ __('account.connected_accounts.linked_at', ['date' => $accountRow['connected_at']]) }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <x-account::badge class="bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400">
                                <x-account::icon name="check" class="mr-1 h-3 w-3" />
                                {{ __('account.ui.active') }}
                            </x-account::badge>
                        </div>
                    @endforeach
                </div>
            </div>
        </x-account::account-card>
    @else
        <x-account::empty-state
            title="{{ __('account.empty.connected_accounts.title') }}"
            description="{{ __('account.empty.connected_accounts.description') }}"
        >
            <x-slot:icon>
                <x-account::icon name="link" class="h-8 w-8" />
            </x-slot:icon>
        </x-account::empty-state>
    @endif

    {{-- Available Providers --}}
    <x-account::account-card>
        <div class="p-4 sm:p-6">
            <x-account::section-header title="{{ __('account.connected_accounts.available_providers') }}" description="{{ __('account.connected_accounts.available_providers_desc') }}" />

            <div class="mt-4 grid gap-3 sm:grid-cols-3">
                @foreach ($providers as $provider)
                    @php $isLinked = (bool) ($provider['linked'] ?? false); @endphp
                    <div
                        @class([
                            'flex flex-col items-center gap-2 rounded-lg border bg-gray-50 px-4 py-4 text-center dark:bg-gray-800/50',
                            'border-emerald-300 bg-emerald-50/60 dark:border-emerald-700 dark:bg-emerald-900/20' => $isLinked,
                            'border-dashed border-gray-300 dark:border-gray-600' => ! $isLinked,
                        ])
                    >
                        <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-white shadow-sm dark:bg-gray-900">
                            <x-account::icon :name="$provider['icon'] ?? 'link'" class="h-4 w-4 text-gray-500" />
                        </div>
                        <div class="text-sm font-semibold text-gray-700 dark:text-gray-300">{{ $provider['label'] ?? $provider['key'] ?? '' }}</div>
                        <div class="text-xs text-gray-400 dark:text-gray-500">
                            @if ($isLinked)
                                <span class="inline-flex items-center gap-1 text-emerald-600 dark:text-emerald-400">
                                    <x-account::icon name="check" class="h-3 w-3" />
                                    {{ __('account.connected_accounts.linked') }}
                                </span>
                            @else
                                {{ $provider['key'] ?? '' }}
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </x-account::account-card>
</div>
