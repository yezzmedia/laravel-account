<?php

declare(strict_types=1);

return [

    'panel' => [
        'id' => 'account',
        'path' => 'account',
        'guard' => 'web',
        'back_url' => null,
    ],

    'profile' => [

        'locales' => [
            'en' => 'English',
            'de' => 'Deutsch',
            'fr' => 'Français',
            'es' => 'Español',
            'it' => 'Italiano',
            'nl' => 'Nederlands',
            'pt' => 'Português',
            'pl' => 'Polski',
        ],

        'countries' => [
            'DE' => 'Germany',
            'US' => 'United States',
            'GB' => 'United Kingdom',
            'FR' => 'France',
            'IT' => 'Italy',
            'ES' => 'Spain',
            'NL' => 'Netherlands',
            'AT' => 'Austria',
            'CH' => 'Switzerland',
            'CA' => 'Canada',
            'AU' => 'Australia',
        ],

    ],

    'navigation' => [
        'overview' => ['label' => 'Overview', 'icon' => 'grid'],
        'profile' => ['label' => 'Profile', 'icon' => 'user'],
        'security' => ['label' => 'Security', 'icon' => 'lock'],
        'devices' => ['label' => 'Devices', 'icon' => 'monitor'],
        'activity' => ['label' => 'Activity', 'icon' => 'activity'],
        'privacy' => ['label' => 'Privacy', 'icon' => 'eye'],
        'notifications' => ['label' => 'Notifications', 'icon' => 'bell'],
        'connected_accounts' => ['label' => 'Connected Accounts', 'icon' => 'link'],
        'api_tokens' => ['label' => 'API Tokens', 'icon' => 'key'],
        'appearance' => ['label' => 'Appearance', 'icon' => 'palette'],
        'support' => ['label' => 'Support', 'icon' => 'help-circle'],
    ],

    'activity' => [
        'driver' => 'activitylog',
        'limit' => 10,
    ],

    'security' => [
        'alerts' => [
            'new_device_login' => ['label' => 'New device login', 'default' => true],
            'password_changed' => ['label' => 'Password change', 'default' => true],
            'settings_changed' => ['label' => 'Account settings change', 'default' => true],
        ],
    ],

    'privacy' => [
        'exports_enabled' => true,
        'account_deletion_enabled' => true,
    ],

    'exports' => [
        'storage_disk' => env('ACCOUNT_EXPORT_DISK', 'local'),
        'expire_days' => 7,
        'formats' => ['json', 'csv'],
    ],

    'support' => [
        'links' => [
            ['label' => 'Documentation', 'url' => 'https://example.com/docs', 'icon' => 'book'],
            ['label' => 'Report an issue', 'url' => 'https://example.com/issues', 'icon' => 'bug'],
            ['label' => 'Privacy Policy', 'url' => 'https://example.com/privacy', 'icon' => 'shield'],
            ['label' => 'Terms of Service', 'url' => 'https://example.com/terms', 'icon' => 'file'],
        ],
    ],

];
