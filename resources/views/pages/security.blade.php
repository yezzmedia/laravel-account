@php
    $twoFactor = $pageData['twoFactor'] ?? [];
    $recovery = $pageData['recoveryCodes'] ?? [];
    $score = (float) ($pageData['securityScore']['score'] ?? 0);
    $scoreLabel = $pageData['securityScore']['label'] ?? 'Weak';

    $passwordExists = (bool) ($pageData['password']['exists'] ?? false);

        $factors = [
            ['key' => 'password', 'label' => __('account.security.password'), 'enabled' => $passwordExists],
            ['key' => '2fa', 'label' => __('account.security.two_factor'), 'enabled' => (bool) ($twoFactor['enabled'] ?? false)],
            ['key' => 'recovery', 'label' => __('account.security.recovery_codes'), 'enabled' => count($recovery) >= 8],
            ['key' => 'alerts', 'label' => __('account.security.login_alerts'), 'enabled' => true],
        ];

    $scoreTone = match (true) {
        $score >= 100 => 'success',
        $score >= 50 => 'warning',
        default => 'danger',
    };
    $scoreBadgeClass = match ($scoreTone) {
        'success' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400',
        'warning' => 'bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',
        default => 'bg-rose-50 text-rose-700 dark:bg-rose-900/30 dark:text-rose-400',
    };
@endphp

<div class="space-y-6">
    {{-- Security Hero --}}
    <x-account::page-header
        :title="$pageTitle ?? __('account.pages.security.title')"
        :subtitle="$pageDescription ?? __('account.pages.security.description')"
        color="rose"
    >
        <x-slot:icon>
            <x-account::icon name="shield" class="h-5 w-5" />
        </x-slot:icon>
        <x-slot:badges>
            <x-account::badge :class="$twoFactor['enabled'] ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-rose-50 text-rose-700 dark:bg-rose-900/30 dark:text-rose-400'">
                <x-account::icon name="shield" class="mr-1 h-3 w-3" />
                {{ $twoFactor['enabled'] ? __('account.security.2fa_active') : __('account.security.2fa_inactive') }}
            </x-account::badge>
            <x-account::badge :class="$scoreBadgeClass">
                {{ __('account.security.score_label', ['score' => (int) $score]) }} · {{ $scoreLabel }}
            </x-account::badge>
        </x-slot:badges>

        <x-slot:meta>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <div class="flex items-center gap-2">
                        <x-account::icon name="shield" class="{{ $score >= 100 ? 'text-emerald-500' : ($score >= 50 ? 'text-amber-500' : 'text-rose-500') }} h-4 w-4" />
                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('account.security.security_score', ['score' => (int) $score]) }}</span>
                    </div>
                    <x-account::progress-bar :value="$score" :max="100" :tone="$scoreTone" class="w-32" />
                </div>
                <span class="text-xs text-gray-500 dark:text-gray-400">{{ $scoreLabel }}</span>
            </div>
            <div class="mt-3 flex flex-wrap items-center gap-1.5">
                @foreach ($factors as $factor)
                    <x-account::badge :class="$factor['enabled'] ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400'">
                        <x-account::icon :name="$factor['enabled'] ? 'check' : 'x'" class="mr-1 h-3 w-3" />
                        {{ $factor['label'] }}
                    </x-account::badge>
                @endforeach
            </div>
        </x-slot:meta>
    </x-account::page-header>

    {{-- Filament Form (password + security notifications as toggleable checkboxes) --}}
    {{ $this->form }}

    {{-- Two-Factor Status & Recovery Codes --}}
    <x-account::account-card>
        <div class="p-4 sm:p-6">
            <x-account::section-header title="{{ __('account.security.two_factor_section') }}" description="{{ __('account.security.two_factor_section_desc') }}" />

            <div class="mt-4 space-y-3">
                <x-account::status-tile
                    :label="__('account.security.status')"
                    :value="$twoFactor['enabled'] ? __('account.ui.active') : __('account.ui.inactive')"
                    :tone="$twoFactor['enabled'] ? 'success' : 'danger'"
                />
            </div>

            @if (count($recovery) > 0)
                <div class="mt-4 border-t border-gray-100 pt-4 dark:border-gray-800">
                    <div class="flex items-center justify-between">
                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('account.security.recovery_codes_label') }}</span>
                        {{ $this->regenerateAction }}
                    </div>
                    <div class="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($recovery as $code)
                            <div class="rounded-lg bg-gray-50 px-3 py-2 font-mono text-xs font-semibold text-gray-700 ring-1 ring-gray-200 dark:bg-gray-800 dark:ring-gray-700 dark:text-gray-300">{{ $code }}</div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </x-account::account-card>
</div>
