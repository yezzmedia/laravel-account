@php
    $twoFactor = $pageData['twoFactor'] ?? [];
    $recovery = $pageData['recoveryCodes'] ?? [];
    $score = (float) ($pageData['securityScore']['score'] ?? 0);
    $scoreLabel = $pageData['securityScore']['label'] ?? 'Weak';

    $passwordExists = (bool) ($pageData['password']['exists'] ?? false);

    $factors = [
        ['key' => 'password', 'label' => __('account::security.password'), 'enabled' => $passwordExists],
        ['key' => '2fa', 'label' => __('account::security.two_factor'), 'enabled' => (bool) ($twoFactor['enabled'] ?? false)],
        ['key' => 'recovery', 'label' => __('account::security.recovery_codes'), 'enabled' => count($recovery) >= 8],
        ['key' => 'alerts', 'label' => __('account::security.login_alerts'), 'enabled' => true],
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
    $scoreColorBar = match ($scoreTone) {
        'success' => 'bg-emerald-400',
        'warning' => 'bg-amber-400',
        default => 'bg-rose-400',
    };
    $scoreBg = match ($scoreTone) {
        'success' => 'bg-emerald-50 dark:bg-emerald-900/20',
        'warning' => 'bg-amber-50 dark:bg-amber-900/20',
        default => 'bg-rose-50 dark:bg-rose-900/20',
    };
    $scoreIconColor = match ($scoreTone) {
        'success' => 'text-emerald-500',
        'warning' => 'text-amber-500',
        default => 'text-rose-500',
    };
@endphp

<div class="space-y-6">
    {{-- Security Hero --}}
    <x-account::page-header
        :title="$pageTitle ?? __('account::pages.security.title')"
        :subtitle="$pageDescription ?? __('account::pages.security.description')"
        color="rose"
    >
        <x-slot:icon>
            <x-account::icon name="shield" class="h-5 w-5" />
        </x-slot:icon>
        <x-slot:badges>
            <x-account::badge :class="$twoFactor['enabled'] ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-rose-50 text-rose-700 dark:bg-rose-900/30 dark:text-rose-400'">
                <x-account::icon name="shield" class="mr-1 h-3 w-3" />
                {{ $twoFactor['enabled'] ? __('account::security.2fa_active') : __('account::security.2fa_inactive') }}
            </x-account::badge>
            <x-account::badge :class="$scoreBadgeClass">
                {{ __('account::security.score_label', ['score' => (int) $score]) }} · {{ $scoreLabel }}
            </x-account::badge>
            @foreach ($factors as $factor)
                <x-account::badge :class="$factor['enabled'] ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400'">
                    <x-account::icon :name="$factor['enabled'] ? 'check' : 'x'" class="mr-1 h-3 w-3" />
                    {{ $factor['label'] }}
                </x-account::badge>
            @endforeach
        </x-slot:badges>
    </x-account::page-header>

    {{-- Security Score --}}
    <div class="border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
        <div class="p-4 sm:p-6">
            <div class="flex items-center gap-2 mb-4">
                <span class="w-1 h-4 {{ $scoreColorBar }}"></span>
                <h2 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                    {{ __('account::overview.security_score') }}
                </h2>
            </div>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="flex items-center gap-4">
                    <span class="flex-shrink-0 w-12 h-12 {{ $scoreBg }} flex items-center justify-center">
                        <x-account::icon name="shield" class="h-6 w-6 {{ $scoreIconColor }}" />
                    </span>
                    <div>
                        <div class="text-2xl font-bold text-gray-900 dark:text-white">{{ (int) $score }}%</div>
                        <div class="text-sm text-gray-500 dark:text-gray-400">{{ $scoreLabel }}</div>
                    </div>
                </div>
                <div class="flex-1 max-w-xs">
                    <x-account::progress-bar :value="$score" :max="100" :tone="$scoreTone" />
                </div>
            </div>
        </div>
    </div>

    {{-- Security Notifications --}}
    <div class="border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
        <div class="p-4 sm:p-6">
            <div class="flex items-center gap-2 mb-3">
                <span class="w-1 h-4 bg-gray-300 dark:bg-gray-600"></span>
                <h2 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                    {{ __('account::security.notifications_section') }}
                </h2>
            </div>
            <div class="p-3 bg-blue-50/60 dark:bg-blue-900/10 border-l-2 border-blue-400">
                <div class="flex items-start gap-2">
                    <x-account::icon name="info" class="h-4 w-4 text-blue-500 shrink-0 mt-0.5" />
                    <div>
                        <p class="text-xs text-gray-600 dark:text-gray-400 leading-relaxed">
                            {{ __('account::security.notifications_section_desc') }}
                        </p>
                        <a href="{{ url('/'.trim((string) config('account.panel.path', 'account'), '/').'/notifications') }}"
                            class="inline-flex items-center gap-1 mt-2 text-xs font-medium text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300">
                            {{ __('account::navigation.notifications') }}
                            <x-account::icon name="arrow-right" class="h-3 w-3" />
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Password --}}
    <div class="border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
        <div class="p-4 sm:p-6">
            <div class="flex items-center gap-2 mb-4">
                <span class="w-1 h-4 bg-rose-400"></span>
                <h2 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                    {{ __('account::security.password_section') }}
                </h2>
            </div>
            <p class="text-xs text-gray-400 dark:text-gray-500 leading-relaxed mb-4">
                {{ __('account::security.password_section_desc') }}
            </p>

            <div class="space-y-4">
                <div>
                    <label for="sec-current-password" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                        {{ __('account::security.current_password') }}
                    </label>
                    <input
                        id="sec-current-password"
                        type="password"
                        wire:model="data.current_password"
                        class="mt-1 block w-full border border-gray-300 px-3 py-2 text-sm focus:border-rose-500 focus:ring-1 focus:ring-rose-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white dark:placeholder-gray-400"
                    />
                </div>
                <div>
                    <label for="sec-new-password" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                        {{ __('account::security.new_password') }}
                    </label>
                    <input
                        id="sec-new-password"
                        type="password"
                        wire:model.live="data.new_password"
                        class="mt-1 block w-full border border-gray-300 px-3 py-2 text-sm focus:border-rose-500 focus:ring-1 focus:ring-rose-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white dark:placeholder-gray-400"
                    />
                </div>
                <div>
                    <label for="sec-confirm-password" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                        {{ __('account::security.confirm_new_password') }}
                    </label>
                    <input
                        id="sec-confirm-password"
                        type="password"
                        wire:model="data.new_password_confirmation"
                        class="mt-1 block w-full border border-gray-300 px-3 py-2 text-sm focus:border-rose-500 focus:ring-1 focus:ring-rose-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white dark:placeholder-gray-400"
                    />
                </div>
            </div>

            <div class="mt-4">
                <button type="button"
                    wire:click="save"
                    wire:loading.attr="disabled"
                    class="px-4 py-2 bg-white dark:bg-gray-800 border border-rose-300 dark:border-rose-700 text-rose-700 dark:text-rose-300 text-sm font-medium hover:bg-rose-50 dark:hover:bg-rose-900/20 transition disabled:opacity-50 disabled:cursor-not-allowed">
                    {{ __('account::security.save_settings') }}
                </button>
            </div>
        </div>
    </div>

    {{-- Two-Factor Status & Recovery Codes --}}
    <div class="border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
        <div class="divide-y divide-gray-200 dark:divide-gray-800">
            <div class="p-4 sm:p-6">
                <div class="flex items-center gap-2 mb-4">
                    <span class="w-1 h-4 bg-rose-400"></span>
                    <h2 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                        {{ __('account::security.two_factor_section') }}
                    </h2>
                </div>
                <p class="text-xs text-gray-400 dark:text-gray-500 leading-relaxed mb-4">
                    {{ __('account::security.two_factor_section_desc') }}
                </p>

                <x-account::status-tile
                    :label="__('account::security.status')"
                    :value="$twoFactor['enabled'] ? __('account::ui.active') : __('account::ui.inactive')"
                    :tone="$twoFactor['enabled'] ? 'success' : 'danger'"
                />
            </div>

            @if (count($recovery) > 0)
                <div class="p-4 sm:p-6">
                    <div class="flex items-center justify-between mb-4">
                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('account::security.recovery_codes_label') }}</span>
                        <button type="button"
                            wire:click="regenerate"
                            wire:confirm="{{ __('account::security.regenerate_heading') }}"
                            wire:loading.attr="disabled"
                            class="border border-gray-300 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700 disabled:opacity-50 disabled:cursor-not-allowed">
                            {{ __('account::security.regenerate') }}
                        </button>
                    </div>
                    <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($recovery as $code)
                            <div class="bg-gray-50 px-3 py-2 font-mono text-xs font-semibold text-gray-700 border border-gray-200 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-300">{{ $code }}</div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
