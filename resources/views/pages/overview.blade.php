<div class="space-y-6">
    {{-- Welcome Hero --}}
    @php
        $profile = $pageData['profile'] ?? [];
        $security = $pageData['security'] ?? [];
        $devices = $pageData['devices'] ?? [];
        $activity = $pageData['activity'] ?? [];
        $stats = $pageData['stats'] ?? [];

        $greetingName = $profile['name'] ?? __('account.overview.welcome_back', ['name' => 'there']);
        $twoFactorEnabled = (bool) ($security['twoFactor']['enabled'] ?? false);
        $emailVerified = (bool) ($profile['email_verified'] ?? false);
        $securityScore = (float) ($security['securityScore']['score'] ?? 0);
        $securityLabel = (string) ($security['securityScore']['label'] ?? 'Weak');
        $sessionCount = (int) ($devices['stats']['total'] ?? 0);
        $joinedAtHuman = $profile['joined_at_human'] ?? null;

        $scoreTone = match (true) {
            $securityScore >= 100 => 'success',
            $securityScore >= 50 => 'warning',
            default => 'danger',
        };
        $securityBadgeClass = match ($scoreTone) {
            'success' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400',
            'warning' => 'bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',
            default => 'bg-rose-50 text-rose-700 dark:bg-rose-900/30 dark:text-rose-400',
        };
    @endphp

    <x-account::hero
        :title="__('account.overview.welcome_back', ['name' => $greetingName])"
        :subtitle="$joinedAtHuman ? __('account.overview.member_since', ['date' => $joinedAtHuman]) : __('account.pages.overview.title')"
    >
        <x-slot:avatar>
            <x-account::avatar :name="$profile['initials'] ?? '?'" size="xl" class="ring-4 ring-white dark:ring-gray-900 shadow-lg" />
        </x-slot:avatar>

        <x-slot:badges>
            <x-account::badge class="bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400">
                <x-account::icon name="check" class="mr-1 h-3 w-3" />
                {{ $emailVerified ? __('account.overview.email_verified') : __('account.overview.email_pending') }}
            </x-account::badge>
            <x-account::badge :class="$twoFactorEnabled ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400'">
                <x-account::icon :name="$twoFactorEnabled ? 'shield' : 'alert-circle'" class="mr-1 h-3 w-3" />
                {{ $twoFactorEnabled ? __('account.overview.2fa_active') : __('account.overview.2fa_inactive') }}
            </x-account::badge>
            <x-account::badge :class="$securityBadgeClass">
                <x-account::icon name="shield" class="mr-1 h-3 w-3" />
                {{ __('account.overview.security_section') }}: {{ $securityLabel }}
            </x-account::badge>
        </x-slot:badges>

        <x-slot:actions>
            <a href="{{ url('/'.trim((string) config('account.panel.path', 'account'), '/').'/profile') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">
                <x-account::icon name="user" class="h-3.5 w-3.5" />
                {{ __('account.overview.profile') }}
            </a>
            <a href="{{ url('/'.trim((string) config('account.panel.path', 'account'), '/').'/security') }}" class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-medium text-white transition hover:bg-blue-700">
                <x-account::icon name="lock" class="h-3.5 w-3.5" />
                {{ __('account.overview.security') }}
            </a>
        </x-slot:actions>
    </x-account::hero>

    {{-- Stats Row --}}
    <div class="grid gap-4 sm:grid-cols-3">
        @foreach ($stats as $stat)
            <x-account::stat-card
                :label="$stat['label']"
                :value="$stat['value']"
                :color="$stat['color'] ?? 'text-gray-900'"
            />
        @endforeach
    </div>

    {{-- Two-Column: Activity + Security Overview --}}
    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Recent Activity (2/3 width) --}}
        <x-account::account-card class="lg:col-span-2">
            <div class="p-4 sm:p-6">
                <x-account::section-header title="{{ __('account.overview.recent_activity') }}" description="{{ __('account.overview.recent_activity_desc') }}" />

                @php $recentItems = array_slice($activity['items'] ?? [], 0, 6); @endphp
                @forelse ($recentItems as $item)
                    @php
                        $cat = (string) ($item['category'] ?? 'account');
                        $iconColor = match ($cat) {
                            'security' => 'amber',
                            'role' => 'purple',
                            'permission' => 'indigo',
                            'account' => 'blue',
                            default => 'gray',
                        };
                        $iconName = match ($cat) {
                            'security' => 'shield',
                            'role' => 'user',
                            'permission' => 'key',
                            default => 'activity',
                        };
                    @endphp
                    <div class="mt-3 flex items-center gap-3 first:mt-4">
                        <x-account::icon-tile :icon="$iconName" :color="$iconColor" />
                        <div class="min-w-0">
                            <div class="truncate text-sm font-medium text-gray-900 dark:text-white">{{ $item['title'] ?? __('account.activity.unknown') }}</div>
                            <div class="truncate text-xs text-gray-500 dark:text-gray-400">{{ $item['detail'] ?? '' }} · {{ $item['meta'] ?? '' }}</div>
                        </div>
                    </div>
                @empty
                    <div class="mt-4">
                        <x-account::empty-state
                            title="{{ __('account.empty.overview_activity.title') }}"
                            description="{{ __('account.empty.overview_activity.description') }}"
                        />
                    </div>
                @endforelse
            </div>
        </x-account::account-card>

        {{-- Security Overview (1/3 width) --}}
        <x-account::account-card>
            <div class="p-4 sm:p-6">
                <x-account::section-header title="{{ __('account.overview.security_section') }}" description="{{ __('account.overview.security_section_desc') }}" />

                <div class="mt-4 space-y-4">
                    {{-- Security Score --}}
                    <x-account::progress-bar
                        :value="$securityScore"
                        :max="100"
                        :tone="$scoreTone"
                        :label="__('account.overview.security_score')"
                    />

                    <x-account::status-tile :label="__('account.overview.two_factor')" :value="$twoFactorEnabled ? __('account.ui.active') : __('account.ui.inactive')" :tone="$twoFactorEnabled ? 'success' : 'warning'" />
                    <x-account::status-tile :label="__('account.overview.email')" :value="$emailVerified ? __('account.ui.verified') : __('account.ui.pending')" :tone="$emailVerified ? 'success' : 'warning'" />
                    <x-account::status-tile :label="__('account.overview.sessions')" :value="(string) $sessionCount" />

                    <a href="{{ url('/'.trim((string) config('account.panel.path', 'account'), '/').'/security') }}" class="mt-2 inline-flex w-full items-center justify-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">
                        {{ __('account.overview.manage_security') }}
                        <x-account::icon name="arrow-right" class="h-3.5 w-3.5" />
                    </a>
                </div>
            </div>
        </x-account::account-card>
    </div>
</div>
