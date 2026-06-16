@php
    $prefs = $pageData['preferences'] ?? [];
    $inbox = $pageData['inbox'] ?? [];
    $unreadCount = (int) ($pageData['unreadCount'] ?? 0);
    $totalActive = 0;
    $totalAll = 0;
    foreach ($prefs as $group) {
        foreach ($group as $enabled) {
            $totalAll++;
            if ($enabled) $totalActive++;
        }
    }
@endphp

<div class="space-y-6">
    {{-- Notifications Hero --}}
    <x-account::page-header
        :title="$pageTitle ?? __('account::pages.notifications.title')"
        :subtitle="$pageDescription ?? __('account::pages.notifications.description')"
        color="purple"
    >
        <x-slot:icon>
            <x-account::icon name="bell" class="h-5 w-5" />
        </x-slot:icon>
        <x-slot:badges>
            <x-account::badge class="bg-purple-50 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400">
                <x-account::icon name="bell" class="mr-1 h-3 w-3" />
                {{ $totalActive }}/{{ $totalAll }} {{ __('account::notifications.active') }}
            </x-account::badge>
            @if ($unreadCount > 0)
                <x-account::badge class="bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400">
                    <x-account::icon name="bell" class="mr-1 h-3 w-3" />
{{ $unreadCount }} {{ __('account::notifications.unread') }}
                </x-account::badge>
            @endif
        </x-slot:badges>
    </x-account::page-header>

    {{-- Received Notifications Inbox --}}
    <x-account::account-card>
        <div class="p-4 sm:p-6">
            <div class="flex items-center justify-between">
                <x-account::section-header
                    title="{{ __('account::notifications.received') }}"
                    description="{{ __('account::notifications.received_desc', ['unread' => $unreadCount, 'total' => count($inbox)]) }}"
                />
                @if ($unreadCount > 0)
                    <button
                        type="button"
                        wire:click="markAllAsRead"
                        class="border border-gray-300 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700"
                    >
                        {{ __('account::notifications.mark_all_read') }}
                    </button>
                @endif
            </div>

            @if (count($inbox) > 0)
                <div class="mt-4 space-y-1">
                    @foreach ($inbox as $notif)
                        @php
                            $notifData = $notif['data'] ?? [];
                            $title = $notifData['title'] ?? match ($notif['type'] ?? '') {
                                'NewDeviceLoginNotification' => __('account::notifications.new_device_login'),
                                default => __('account::notifications.notification'),
                            };
                        @endphp
                        <div class="flex items-center justify-between gap-3 p-3 border-l-2 border-transparent hover:border-purple-300 dark:hover:border-purple-700 hover:bg-purple-50/60 dark:hover:bg-purple-900/10 transition {{ $notif['is_unread'] ? 'bg-blue-50/50 dark:bg-blue-950/20' : '' }}">
                            <div class="flex items-center gap-3 min-w-0">
                                @if ($notif['is_unread'])
                                    <span class="h-2 w-2 shrink-0 bg-blue-500"></span>
                                @else
                                    <span class="h-2 w-2 shrink-0 bg-transparent"></span>
                                @endif
                                <div class="min-w-0">
                                    <div class="truncate text-sm font-medium text-gray-900 dark:text-white">
                                        {{ $title }}
                                    </div>
                                    <div class="truncate text-xs text-gray-500 dark:text-gray-400">
                                        {{ $notif['created_at_diff'] ?? '' }}
                                        @if (! empty($notifData['ip']))
                                            &middot; {{ $notifData['ip'] }}
                                        @endif
                                    </div>
                                </div>
                            </div>
                            @if ($notif['is_unread'])
                                <button
                                    type="button"
                                    wire:click="markAsRead('{{ $notif['id'] }}')"
                                    class="shrink-0 border border-gray-300 bg-white px-2 py-1 text-xs font-medium text-gray-600 hover:bg-gray-50 hover:text-blue-600 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-400 dark:hover:text-blue-400"
                                >
                                    {{ __('account::notifications.mark_read') }}
                                </button>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <div class="mt-4 border-2 border-dashed border-gray-200 p-6 text-center dark:border-gray-700">
                    <x-account::icon name="bell" class="mx-auto h-8 w-8 text-gray-300 dark:text-gray-600" />
                    <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                        {{ __('account::notifications.empty') }}
                    </p>
                    <p class="text-xs text-gray-400 dark:text-gray-500">
                        {{ __('account::notifications.empty_desc') }}
                    </p>
                </div>
            @endif
        </div>
    </x-account::account-card>

    {{-- Notification Preferences --}}
    @php
        $categories = [
            'security_alerts' => ['icon' => 'shield'],
            'account_updates' => ['icon' => 'user'],
            'marketing' => ['icon' => 'mail'],
            'product_news' => ['icon' => 'info'],
        ];
        $channels = [
            'email' => __('account::notifications.channel_email'),
            'in_app' => __('account::notifications.channel_in_app'),
        ];
    @endphp

    <div class="border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
        <div class="divide-y divide-gray-200 dark:divide-gray-800">
            <div class="p-4 sm:p-6">
                <div class="flex items-center gap-2 mb-4">
                    <span class="w-1 h-4 bg-purple-400"></span>
                    <h2 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                        {{ __('account::notifications.preferences_saved_title') }}
                    </h2>
                </div>

                <div class="space-y-1">
                    @foreach ($categories as $catKey => $catInfo)
                        <div class="border-l-2 border-transparent hover:border-purple-300 dark:hover:border-purple-700 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition">
                            <label class="flex items-start gap-3 px-3 pt-3 cursor-pointer">
                                <span class="flex-shrink-0 w-8 h-8 bg-purple-50 dark:bg-purple-900/20 flex items-center justify-center mt-0.5">
                                    <x-account::icon :name="$catInfo['icon']" class="h-4 w-4 text-purple-500" />
                                </span>
                                <div class="flex-1 min-w-0">
                                    <span class="block text-sm font-medium text-gray-900 dark:text-white">
                                        {{ __('account::notifications.'.$catKey) }}
                                    </span>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 leading-relaxed">
                                        {{ __('account::notifications.'.$catKey.'_desc') }}
                                    </p>
                                </div>
                                <div class="flex items-center gap-3 shrink-0">
                                    @foreach ($channels as $chKey => $chLabel)
                                        <label class="flex items-center gap-1.5 cursor-pointer" @click.stop>
                                            <input type="checkbox" wire:model="data.{{ $catKey }}_{{ $chKey }}" class="h-4 w-4 border-gray-300 text-purple-600 focus:ring-purple-500 dark:border-gray-600">
                                            <span class="text-xs text-gray-600 dark:text-gray-400">{{ $chLabel }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </label>
                            @if ($catKey === 'security_alerts')
                                <div class="mt-2 mb-1 ml-11 space-y-1">
                                    <label class="flex items-center gap-3 px-3 py-2 border-l-2 border-transparent hover:border-amber-300 dark:hover:border-amber-700 hover:bg-amber-50/60 dark:hover:bg-amber-900/10 transition cursor-pointer">
                                        <input type="checkbox" wire:model="data.security_new_device" class="h-4 w-4 border-gray-300 text-amber-600 focus:ring-amber-500 dark:border-gray-600">
                                        <span class="text-sm text-gray-700 dark:text-gray-300">{{ __('account::security.alert_new_device') }}</span>
                                    </label>
                                    <label class="flex items-center gap-3 px-3 py-2 border-l-2 border-transparent hover:border-amber-300 dark:hover:border-amber-700 hover:bg-amber-50/60 dark:hover:bg-amber-900/10 transition cursor-pointer">
                                        <input type="checkbox" wire:model="data.security_password_change" class="h-4 w-4 border-gray-300 text-amber-600 focus:ring-amber-500 dark:border-gray-600">
                                        <span class="text-sm text-gray-700 dark:text-gray-300">{{ __('account::security.alert_password_change') }}</span>
                                    </label>
                                    <label class="flex items-center gap-3 px-3 py-2 border-l-2 border-transparent hover:border-amber-300 dark:hover:border-amber-700 hover:bg-amber-50/60 dark:hover:bg-amber-900/10 transition cursor-pointer">
                                        <input type="checkbox" wire:model="data.security_settings_change" class="h-4 w-4 border-gray-300 text-amber-600 focus:ring-amber-500 dark:border-gray-600">
                                        <span class="text-sm text-gray-700 dark:text-gray-300">{{ __('account::security.alert_settings_change') }}</span>
                                    </label>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="p-4 sm:p-6">
                <button wire:click="save" wire:loading.attr="disabled"
                    class="px-4 py-2 bg-white dark:bg-gray-800 border border-purple-300 dark:border-purple-700 text-purple-700 dark:text-purple-300 text-sm font-medium hover:bg-purple-50 dark:hover:bg-purple-900/20 transition disabled:opacity-50 disabled:cursor-not-allowed">
                    {{ __('account::notifications.save_preferences') }}
                </button>
            </div>
        </div>
    </div>
</div>
