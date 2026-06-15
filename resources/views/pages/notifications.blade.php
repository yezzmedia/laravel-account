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
        :title="$pageTitle ?? __('account.pages.notifications.title')"
        :subtitle="$pageDescription ?? __('account.pages.notifications.description')"
        color="purple"
    >
        <x-slot:icon>
            <x-account::icon name="bell" class="h-5 w-5" />
        </x-slot:icon>
        <x-slot:badges>
            <x-account::badge class="bg-purple-50 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400">
                <x-account::icon name="bell" class="mr-1 h-3 w-3" />
                {{ $totalActive }}/{{ $totalAll }} {{ __('account.notifications.active') }}
            </x-account::badge>
            @if ($unreadCount > 0)
                <x-account::badge class="bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400">
                    <x-account::icon name="bell" class="mr-1 h-3 w-3" />
{{ $unreadCount }} {{ __('account.notifications.unread') }}
                </x-account::badge>
            @endif
        </x-slot:badges>
    </x-account::page-header>

    {{-- Received Notifications Inbox --}}
    <x-account::account-card>
        <div class="p-4 sm:p-6">
            <div class="flex items-center justify-between">
                <x-account::section-header
                    title="{{ __('account.notifications.received') }}"
                    description="{{ __('account.notifications.received_desc', ['unread' => $unreadCount, 'total' => count($inbox)]) }}"
                />
                @if ($unreadCount > 0)
                    <button
                        type="button"
                        wire:click="markAllAsRead"
                        class="text-xs font-medium text-blue-600 transition hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300"
                    >
                        {{ __('account.notifications.mark_all_read') }}
                    </button>
                @endif
            </div>

            @if (count($inbox) > 0)
                <div class="mt-4 space-y-1">
                    @foreach ($inbox as $notif)
                        @php
                            $notifData = $notif['data'] ?? [];
                            $title = $notifData['title'] ?? match ($notif['type'] ?? '') {
                                'NewDeviceLoginNotification' => __('account.notifications.new_device_login'),
                                default => __('account.notifications.notification'),
                            };
                        @endphp
                        <div class="flex items-center justify-between gap-3 rounded-lg p-3 transition hover:bg-gray-50 dark:hover:bg-gray-800/50 {{ $notif['is_unread'] ? 'bg-blue-50/50 dark:bg-blue-950/20' : '' }}">
                            <div class="flex items-center gap-3 min-w-0">
                                @if ($notif['is_unread'])
                                    <span class="h-2 w-2 shrink-0 rounded-full bg-blue-500"></span>
                                @else
                                    <span class="h-2 w-2 shrink-0 rounded-full bg-transparent"></span>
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
                                    class="shrink-0 text-xs text-gray-400 transition hover:text-blue-600 dark:hover:text-blue-400"
                                >
                                    {{ __('account.notifications.mark_read') }}
                                </button>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <div class="mt-4 rounded-lg border-2 border-dashed border-gray-200 p-6 text-center dark:border-gray-700">
                    <x-account::icon name="bell" class="mx-auto h-8 w-8 text-gray-300 dark:text-gray-600" />
                    <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                        {{ __('account.notifications.empty') }}
                    </p>
                    <p class="text-xs text-gray-400 dark:text-gray-500">
                        {{ __('account.notifications.empty_desc') }}
                    </p>
                </div>
            @endif
        </div>
    </x-account::account-card>

    {{-- Notification Preferences Form --}}
    {{ $this->form }}
</div>
