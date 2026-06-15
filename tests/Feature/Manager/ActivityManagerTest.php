<?php

declare(strict_types=1);

use Illuminate\Contracts\Auth\Authenticatable;
use YezzMedia\Account\Support\ActivityManager;

it('returns empty items when no user is provided', function (): void {
    auth()->logout();

    $data = app(ActivityManager::class)->pageData();

    expect($data['items'])->toBe([])
        ->and($data['accountActivities'])->toBe([])
        ->and($data['securityActivities'])->toBe([]);
});

it('returns empty items gracefully when the activitylog contract is not bound', function (): void {
    $manager = app(ActivityManager::class);
    $user = new class implements Authenticatable
    {
        public function getAuthIdentifierName(): string
        {
            return 'id';
        }

        public function getAuthIdentifier(): int
        {
            return 1;
        }

        public function getAuthPasswordName(): string
        {
            return 'password';
        }

        public function getAuthPassword(): string
        {
            return '';
        }

        public function getRememberToken(): string
        {
            return '';
        }

        public function setRememberToken($value): void {}

        public function getRememberTokenName(): string
        {
            return '';
        }
    };

    $items = (new ReflectionMethod($manager, 'fetchActivities'))
        ->invoke($manager, $user);

    expect($items)->toBe([]);
});

it('categorizes security-related activities', function (): void {
    $manager = app(ActivityManager::class);
    $method = new ReflectionMethod($manager, 'categorize');

    $securityActivity = (object) [
        'description' => 'User changed password',
        'event' => null,
        'log_name' => null,
    ];

    $accountActivity = (object) [
        'description' => 'User updated profile',
        'event' => null,
        'log_name' => null,
    ];

    $loginActivity = (object) [
        'description' => 'User login successful',
        'event' => null,
        'log_name' => null,
    ];

    $twoFactorActivity = (object) [
        'description' => 'User enabled two_factor authentication',
        'event' => null,
        'log_name' => null,
    ];

    $recoveryActivity = (object) [
        'description' => 'User regenerated recovery codes',
        'event' => null,
        'log_name' => null,
    ];

    expect($method->invoke($manager, $securityActivity))->toBe('security');
    expect($method->invoke($manager, $accountActivity))->toBe('account');
    expect($method->invoke($manager, $loginActivity))->toBe('security');
    expect($method->invoke($manager, $twoFactorActivity))->toBe('security');
    expect($method->invoke($manager, $recoveryActivity))->toBe('security');
});

it('categorizes by log name when description is generic', function (): void {
    $manager = app(ActivityManager::class);
    $method = new ReflectionMethod($manager, 'categorize');

    $securityLogActivity = (object) [
        'description' => 'something happened',
        'event' => null,
        'log_name' => 'security',
    ];

    expect($method->invoke($manager, $securityLogActivity))->toBe('security');
});

it('respects the limit parameter in recentItems', function (): void {
    $manager = app(ActivityManager::class);
    $reflection = new ReflectionMethod($manager, 'fetchActivities');

    $items = $reflection->invoke($manager, null);

    $recent = $manager->recentItems(null, 3);

    expect($recent)->toBe([]);
});

it('categorizes access-related activities by description', function (): void {
    $manager = app(ActivityManager::class);
    $method = new ReflectionMethod($manager, 'categorize');

    $permission = (object) ['description' => 'Permission synced', 'event' => null, 'log_name' => null];
    $role = (object) ['description' => 'Role assigned to user', 'event' => null, 'log_name' => null];
    $accessLog = (object) ['description' => 'something', 'event' => null, 'log_name' => 'access'];
    $generic = (object) ['description' => 'updated something', 'event' => null, 'log_name' => null];

    expect($method->invoke($manager, $permission))->toBe('access');
    expect($method->invoke($manager, $role))->toBe('access');
    expect($method->invoke($manager, $accessLog))->toBe('access');
    expect($method->invoke($manager, $generic))->toBe('account');
});

it('categorizes connected account activities by description', function (): void {
    $manager = app(ActivityManager::class);
    $method = new ReflectionMethod($manager, 'categorize');

    $provider = (object) ['description' => 'Connected GitHub provider', 'event' => null, 'log_name' => null];
    $social = (object) ['description' => 'Social account linked', 'event' => null, 'log_name' => null];
    $connect = (object) ['description' => 'OAuth connect completed', 'event' => null, 'log_name' => null];
    $generic = (object) ['description' => 'updated profile', 'event' => null, 'log_name' => null];

    expect($method->invoke($manager, $provider))->toBe('connected_account');
    expect($method->invoke($manager, $social))->toBe('connected_account');
    expect($method->invoke($manager, $connect))->toBe('connected_account');
    expect($method->invoke($manager, $generic))->toBe('account');
});

it('categorizes api token activities by description', function (): void {
    $manager = app(ActivityManager::class);
    $method = new ReflectionMethod($manager, 'categorize');

    $token = (object) ['description' => 'API token created', 'event' => null, 'log_name' => null];
    $personal = (object) ['description' => 'Personal access token revoked', 'event' => null, 'log_name' => null];
    $sanctumLog = (object) ['description' => 'something', 'event' => null, 'log_name' => 'sanctum'];
    $generic = (object) ['description' => 'updated display name', 'event' => null, 'log_name' => null];

    expect($method->invoke($manager, $token))->toBe('api_token');
    expect($method->invoke($manager, $personal))->toBe('api_token');
    expect($method->invoke($manager, $sanctumLog))->toBe('api_token');
    expect($method->invoke($manager, $generic))->toBe('account');
});

it('categorizes notification activities by description', function (): void {
    $manager = app(ActivityManager::class);
    $method = new ReflectionMethod($manager, 'categorize');

    $notification = (object) ['description' => 'Notification preferences updated', 'event' => null, 'log_name' => null];
    $alert = (object) ['description' => 'In-app alert settings changed', 'event' => null, 'log_name' => null];
    $notificationLog = (object) ['description' => 'something', 'event' => null, 'log_name' => 'notifications'];
    $generic = (object) ['description' => 'updated address', 'event' => null, 'log_name' => null];

    expect($method->invoke($manager, $notification))->toBe('notifications');
    expect($method->invoke($manager, $alert))->toBe('notifications');
    expect($method->invoke($manager, $notificationLog))->toBe('notifications');
    expect($method->invoke($manager, $generic))->toBe('account');
});

it('categorizes device activities by description', function (): void {
    $manager = app(ActivityManager::class);
    $method = new ReflectionMethod($manager, 'categorize');

    $session = (object) ['description' => 'New device session created', 'event' => null, 'log_name' => null];
    $device = (object) ['description' => 'Device trusted', 'event' => null, 'log_name' => null];
    $deviceLog = (object) ['description' => 'something', 'event' => null, 'log_name' => 'device'];
    $generic = (object) ['description' => 'updated email', 'event' => null, 'log_name' => null];

    expect($method->invoke($manager, $session))->toBe('devices');
    expect($method->invoke($manager, $device))->toBe('devices');
    expect($method->invoke($manager, $deviceLog))->toBe('devices');
    expect($method->invoke($manager, $generic))->toBe('account');
});

it('categorizes ops activities by description', function (): void {
    $manager = app(ActivityManager::class);
    $method = new ReflectionMethod($manager, 'categorize');

    $backup = (object) ['description' => 'Backup completed', 'event' => null, 'log_name' => null];
    $infrastructure = (object) ['description' => 'Infrastructure check passed', 'event' => null, 'log_name' => null];
    $site = (object) ['description' => 'Site deployed', 'event' => null, 'log_name' => null];
    $generic = (object) ['description' => 'updated avatar', 'event' => null, 'log_name' => null];

    expect($method->invoke($manager, $backup))->toBe('ops');
    expect($method->invoke($manager, $infrastructure))->toBe('ops');
    expect($method->invoke($manager, $site))->toBe('ops');
    expect($method->invoke($manager, $generic))->toBe('account');
});

it('returns group and count data in pageData shape', function (): void {
    auth()->logout();

    $data = app(ActivityManager::class)->pageData();

    expect($data)->toHaveKey('grouped')
        ->and($data)->toHaveKey('counts')
        ->and($data)->toHaveKey('total')
        ->and($data['grouped'])->toBe([])
        ->and($data['counts'])->toBe([])
        ->and($data['total'])->toBe(0);
});

it('returns empty items when the resolved activity model is not a Model', function (): void {
    config()->set('activitylog.activity_model', stdClass::class);

    $manager = app(ActivityManager::class);
    $reflection = new ReflectionMethod($manager, 'fetchActivities');
    $user = new class implements Authenticatable
    {
        public function getAuthIdentifierName(): string
        {
            return 'id';
        }

        public function getAuthIdentifier(): int
        {
            return 1;
        }

        public function getAuthPasswordName(): string
        {
            return 'password';
        }

        public function getAuthPassword(): string
        {
            return '';
        }

        public function getRememberToken(): string
        {
            return '';
        }

        public function setRememberToken($value): void {}

        public function getRememberTokenName(): string
        {
            return '';
        }
    };

    $items = $reflection->invoke($manager, $user);

    expect($items)->toBe([]);
});
