@php
    $profile = $pageData['profile'] ?? [];
    $security = $pageData['security'] ?? [];
    $devices = $pageData['devices'] ?? [];
    $activity = $pageData['activity'] ?? [];
    $connectedCount = (int) ($pageData['connectedCount'] ?? 0);
    $unreadCount = (int) ($pageData['unreadCount'] ?? 0);

    $greetingName = $profile['name'] ?? 'there';
    $twoFactorEnabled = (bool) ($security['twoFactor']['enabled'] ?? false);
    $emailVerified = (bool) ($profile['email_verified'] ?? false);
    $securityScore = (float) ($security['securityScore']['score'] ?? 0);
    $securityLabel = (string) ($security['securityScore']['label'] ?? 'Weak');
    $sessionCount = (int) ($devices['stats']['total'] ?? 0);
    $joinedAtHuman = $profile['joined_at_human'] ?? null;

    $profileCompletion = $pageData['profileCompletion'] ?? [];
    $profileFilled = (int) ($profileCompletion['filled'] ?? 0);
    $profileTotal = (int) ($profileCompletion['total'] ?? 0);
    $profilePct = $profileTotal > 0 ? (int) round(($profileFilled / $profileTotal) * 100) : 0;
    $scoreTone = match (true) {
        $securityScore >= 100 => 'success',
        $securityScore >= 50 => 'warning',
        default => 'danger',
    };
    $scoreBadgeClass = match ($scoreTone) {
        'success' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400',
        'warning' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',
        default => 'bg-rose-100 text-rose-700 dark:bg-rose-900/30 dark:text-rose-400',
    };
@endphp

<div class="space-y-6">
    {{-- Welcome Hero --}}
    <x-account::page-header
        :title="__('account::overview.welcome_back', ['name' => $greetingName])"
        :subtitle="$joinedAtHuman ? __('account::overview.member_since', ['date' => $joinedAtHuman]) : null"
        color="blue"
    >
        <x-slot:icon>
            <x-account::avatar :name="$profile['initials'] ?? '?'" size="lg" :src="$profile['avatar_url'] ?? null" />
        </x-slot:icon>
        <x-slot:badges>
            <x-account::badge :class="$emailVerified ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400'">
                <x-account::icon :name="$emailVerified ? 'check' : 'alert-circle'" class="mr-1 h-3 w-3" />
                {{ $emailVerified ? __('account::overview.email_verified') : __('account::overview.email_pending') }}
            </x-account::badge>
            <x-account::badge :class="$twoFactorEnabled ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400'">
                <x-account::icon :name="$twoFactorEnabled ? 'shield' : 'alert-circle'" class="mr-1 h-3 w-3" />
                {{ $twoFactorEnabled ? __('account::overview.2fa_active') : __('account::overview.2fa_inactive') }}
            </x-account::badge>
            <x-account::badge class="{{ $scoreBadgeClass }}">
                <x-account::icon name="shield" class="mr-1 h-3 w-3" />
                {{ __('account::overview.security_section') }}: {{ $securityLabel }}
            </x-account::badge>
        </x-slot:badges>

        <x-slot:actions>
            <a href="{{ url('/'.trim((string) config('account.panel.path', 'account'), '/').'/profile') }}" class="inline-flex items-center gap-1.5 border border-gray-300 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">
                <x-account::icon name="user" class="h-3.5 w-3.5" />
                {{ __('account::overview.profile') }}
            </a>
            <a href="{{ url('/'.trim((string) config('account.panel.path', 'account'), '/').'/security') }}" class="inline-flex items-center gap-1.5 border border-blue-300 bg-white px-3 py-1.5 text-xs font-medium text-blue-700 hover:bg-blue-100 dark:border-blue-700 dark:bg-gray-800 dark:text-blue-300 dark:hover:bg-blue-900/20">
                <x-account::icon name="lock" class="h-3.5 w-3.5" />
                {{ __('account::overview.security') }}
            </a>
        </x-slot:actions>
    </x-account::page-header>

    {{-- Two-Column: News + Quick Links / Security --}}
    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Left: News & Updates --}}
        <div class="lg:col-span-2 space-y-6">
            {{-- News Feed --}}
            <div class="border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
                <div class="p-4 sm:p-6">
                    <div class="flex items-center gap-2 mb-4">
                        <span class="w-1 h-4 bg-blue-400"></span>
                        <h2 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            News & Updates
                        </h2>
                    </div>

                    <div class="p-3 bg-blue-100/50 dark:bg-blue-900/10 border-l-2 border-blue-400">
                        <p class="text-xs text-gray-500 dark:text-gray-400 leading-relaxed">
                            Blog posts, developer updates, and operational news will appear here. Stay tuned.
                        </p>
                    </div>
                </div>
            </div>

            {{-- Recent Activity --}}
            <div class="border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
                <div class="p-4 sm:p-6">
                    <div class="flex items-center gap-2 mb-4">
                        <span class="w-1 h-4 bg-gray-300 dark:bg-gray-600"></span>
                        <h2 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            {{ __('account::overview.recent_activity') }}
                        </h2>
                        <span class="text-xs text-gray-400">({{ count($activity['items'] ?? []) }})</span>
                    </div>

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
                            $iconBg = match ($iconColor) {
                                'amber' => 'bg-amber-100 dark:bg-amber-900/20',
                                'purple' => 'bg-purple-50 dark:bg-purple-900/20',
                                'indigo' => 'bg-indigo-50 dark:bg-indigo-900/20',
                                'blue' => 'bg-blue-100 dark:bg-blue-900/20',
                                default => 'bg-gray-50 dark:bg-gray-800',
                            };
                            $iconFg = match ($iconColor) {
                                'amber' => 'text-amber-500',
                                'purple' => 'text-purple-500',
                                'indigo' => 'text-indigo-500',
                                'blue' => 'text-blue-500',
                                default => 'text-gray-400',
                            };
                        @endphp
                        <div class="flex items-center gap-3 px-3 py-3 border-l-2 border-transparent hover:border-blue-300 dark:hover:border-blue-700 hover:bg-blue-100/60 dark:hover:bg-blue-900/10 transition">
                            <span class="flex-shrink-0 w-8 h-8 {{ $iconBg }} flex items-center justify-center">
                                <x-account::icon :name="$iconName" class="h-4 w-4 {{ $iconFg }}" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="text-sm font-medium text-gray-900 dark:text-white truncate">{{ $item['title'] ?? __('account::activity.unknown') }}</div>
                                <div class="text-xs text-gray-500 dark:text-gray-400">{{ $item['detail'] ?? '' }} · {{ $item['meta'] ?? '' }}</div>
                            </div>
                        </div>
                    @empty
                        <x-account::empty-state
                            title="{{ __('account::empty.overview_activity.title') }}"
                            description="{{ __('account::empty.overview_activity.description') }}"
                        />
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Right Column: Quick Links + Security --}}
        <div class="space-y-6">
            {{-- Quick Links --}}
            <div class="border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
                <div class="p-4 sm:p-6">
                    <div class="flex items-center gap-2 mb-3">
                        <span class="w-1 h-4 bg-blue-400"></span>
                        <h2 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Quick Links
                        </h2>
                    </div>
                    <div class="space-y-0.5">
                        <a href="{{ url('/'.trim((string) config('account.panel.path', 'account'), '/').'/notifications') }}"
                            class="flex items-center justify-between gap-3 px-3 py-2.5 border-l-2 border-transparent hover:border-purple-300 dark:hover:border-purple-700 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="flex-shrink-0 w-7 h-7 bg-purple-50 dark:bg-purple-900/20 flex items-center justify-center">
                                    <x-account::icon name="bell" class="h-3.5 w-3.5 text-purple-500" />
                                </span>
                                <span class="text-sm text-gray-900 dark:text-white">Notifications</span>
                                @if ($unreadCount > 0)
                                    <span class="text-xs font-medium text-purple-600 dark:text-purple-400">{{ $unreadCount }} unread</span>
                                @endif
                            </div>
                            <x-account::icon name="arrow-right" class="h-3.5 w-3.5 text-gray-400" />
                        </a>
                        <a href="{{ url('/'.trim((string) config('account.panel.path', 'account'), '/').'/connected-accounts') }}"
                            class="flex items-center justify-between gap-3 px-3 py-2.5 border-l-2 border-transparent hover:border-emerald-300 dark:hover:border-emerald-700 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="flex-shrink-0 w-7 h-7 bg-emerald-50 dark:bg-emerald-900/20 flex items-center justify-center">
                                    <x-account::icon name="link" class="h-3.5 w-3.5 text-emerald-500" />
                                </span>
                                <span class="text-sm text-gray-900 dark:text-white">Connected Accounts</span>
                                <span class="text-xs text-gray-400">{{ $connectedCount }} linked</span>
                            </div>
                            <x-account::icon name="arrow-right" class="h-3.5 w-3.5 text-gray-400" />
                        </a>
                        <a href="{{ url('/'.trim((string) config('account.panel.path', 'account'), '/').'/devices') }}"
                            class="flex items-center justify-between gap-3 px-3 py-2.5 border-l-2 border-transparent hover:border-blue-300 dark:hover:border-blue-700 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="flex-shrink-0 w-7 h-7 bg-blue-50 dark:bg-blue-900/20 flex items-center justify-center">
                                    <x-account::icon name="monitor" class="h-3.5 w-3.5 text-blue-500" />
                                </span>
                                <span class="text-sm text-gray-900 dark:text-white">Active Devices</span>
                                <span class="text-xs text-gray-400">{{ $sessionCount }} {{ $sessionCount === 1 ? 'session' : 'sessions' }}</span>
                            </div>
                            <x-account::icon name="arrow-right" class="h-3.5 w-3.5 text-gray-400" />
                        </a>
                    </div>
                </div>
            </div>

            {{-- Security Overview --}}
            <div class="border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
                <div class="p-4 sm:p-6">
                    <div class="flex items-center gap-2 mb-4">
                        <span class="w-1 h-4 {{ $scoreTone === 'success' ? 'bg-emerald-400' : ($scoreTone === 'warning' ? 'bg-amber-400' : 'bg-rose-400') }}"></span>
                        <h2 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            {{ __('account::overview.security_section') }}
                        </h2>
                    </div>

                    <div class="space-y-4">
                        @php
                            $scoreBorder = match (true) {
                                $securityScore >= 100 => 'border-l-2 border-emerald-400 dark:border-emerald-600 bg-emerald-100 dark:bg-emerald-900/20',
                                $securityScore >= 50 => 'border-l-2 border-amber-400 dark:border-amber-600 bg-amber-100 dark:bg-amber-900/20',
                                default => 'border-l-2 border-rose-400 dark:border-rose-600 bg-rose-100 dark:bg-rose-900/20',
                            };
                            $profileBorder = match (true) {
                                $profilePct >= 100 => 'border-l-2 border-emerald-400 dark:border-emerald-600 bg-emerald-100 dark:bg-emerald-900/20',
                                $profilePct >= 50 => 'border-l-2 border-amber-400 dark:border-amber-600 bg-amber-100 dark:bg-amber-900/20',
                                default => 'border-l-2 border-blue-400 dark:border-blue-600 bg-blue-100 dark:bg-blue-900/20',
                            };
                        @endphp
                        <div class="flex items-center gap-3 p-3 {{ $scoreBorder }}">
                            <span class="flex-shrink-0 w-10 h-10 flex items-center justify-center {{ match (true) {
                                $securityScore >= 100 => 'text-emerald-500',
                                $securityScore >= 50 => 'text-amber-500',
                                default => 'text-rose-500',
                            } }}">
                                <x-account::icon name="shield" class="h-5 w-5" />
                            </span>
                            <div class="flex-1 min-w-0">
                                <div class="text-lg font-bold text-gray-900 dark:text-white">{{ (int) $securityScore }}%</div>
                                <div class="text-xs text-gray-500 dark:text-gray-400">{{ __('account::overview.security_score') }}</div>
                            </div>
                        </div>

                        <x-account::progress-bar :value="$securityScore" :max="100" :tone="$scoreTone" />

                        <div class="flex items-center gap-3 p-3 {{ $profileBorder }}">
                            <span class="flex-shrink-0 w-10 h-10 flex items-center justify-center {{ match (true) {
                                $profilePct >= 100 => 'text-emerald-500',
                                $profilePct >= 50 => 'text-amber-500',
                                default => 'text-blue-500',
                            } }}">
                                <x-account::icon name="user" class="h-5 w-5" />
                            </span>
                            <div class="flex-1 min-w-0">
                                <div class="text-lg font-bold text-gray-900 dark:text-white">{{ $profilePct }}%</div>
                                <div class="text-xs text-gray-500 dark:text-gray-400">
                                    {{ __('account::profile.profile_complete', ['pct' => $profilePct]) }}
                                    &middot; {{ $profileFilled }}/{{ $profileTotal }}
                                </div>
                            </div>
                        </div>

                        <a href="{{ url('/'.trim((string) config('account.panel.path', 'account'), '/').'/security') }}" class="inline-flex w-full items-center justify-center gap-1.5 border border-gray-300 bg-white px-3 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">
                            {{ __('account::overview.manage_security') }}
                            <x-account::icon name="arrow-right" class="h-3.5 w-3.5" />
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
