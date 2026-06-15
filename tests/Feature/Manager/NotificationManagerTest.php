<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use YezzMedia\Account\Notifications\NewDeviceLoginNotification;
use YezzMedia\Account\Support\NotificationManager;
use YezzMedia\Account\Tests\Fixtures\TestUser;

it('exposes two channels: email and in_app', function (): void {
    $channels = app(NotificationManager::class)->channels();

    expect($channels)->toHaveCount(2)
        ->and(array_column($channels, 'key'))->toBe(['email', 'in_app']);
});

it('returns default preferences when no user is provided', function (): void {
    auth()->logout();

    $preferences = app(NotificationManager::class)->preferences();

    expect($preferences)->toHaveKeys(['security_alerts', 'account_updates', 'marketing', 'product_news'])
        ->and($preferences['security_alerts']['email'])->toBeTrue()
        ->and($preferences['security_alerts']['in_app'])->toBeTrue()
        ->and($preferences['marketing']['email'])->toBeFalse()
        ->and($preferences['marketing']['in_app'])->toBeFalse();
});

it('returns default preferences when user has no stored preferences', function (): void {
    $user = TestUser::create([
        'name' => 'Plain User',
        'email' => 'plain@example.com',
    ]);

    $preferences = app(NotificationManager::class)->preferences($user);

    expect($preferences)->toBe([
        'security_alerts' => ['email' => true, 'in_app' => true],
        'account_updates' => ['email' => false, 'in_app' => true],
        'marketing' => ['email' => false, 'in_app' => false],
        'product_news' => ['email' => false, 'in_app' => true],
    ]);
});

it('overlays stored preferences on top of defaults', function (): void {
    $user = TestUser::create([
        'name' => 'Custom User',
        'email' => 'custom@example.com',
    ]);

    DB::table('user_notification_preferences')->insert([
        ['user_id' => $user->id, 'channel' => 'email', 'category' => 'marketing', 'enabled' => true, 'created_at' => now(), 'updated_at' => now()],
        ['user_id' => $user->id, 'channel' => 'in_app', 'category' => 'product_news', 'enabled' => false, 'created_at' => now(), 'updated_at' => now()],
    ]);

    $preferences = app(NotificationManager::class)->preferences($user);

    expect($preferences['marketing']['email'])->toBeTrue()
        ->and($preferences['product_news']['in_app'])->toBeFalse()
        ->and($preferences['security_alerts']['email'])->toBeTrue();
});

it('updates all preferences and persists them to the database', function (): void {
    $user = TestUser::create([
        'name' => 'Update User',
        'email' => 'update@example.com',
    ]);

    app(NotificationManager::class)->updatePreferences($user, [
        'security_alerts_email' => false,
        'security_alerts_in_app' => false,
        'account_updates_email' => true,
        'account_updates_in_app' => false,
        'marketing_email' => true,
        'marketing_in_app' => true,
        'product_news_email' => false,
        'product_news_in_app' => true,
    ]);

    $prefs = app(NotificationManager::class)->preferences($user);

    expect($prefs['security_alerts']['email'])->toBeFalse()
        ->and($prefs['security_alerts']['in_app'])->toBeFalse()
        ->and($prefs['account_updates']['email'])->toBeTrue()
        ->and($prefs['account_updates']['in_app'])->toBeFalse()
        ->and($prefs['marketing']['email'])->toBeTrue()
        ->and($prefs['marketing']['in_app'])->toBeTrue()
        ->and($prefs['product_news']['email'])->toBeFalse()
        ->and($prefs['product_news']['in_app'])->toBeTrue();
});

it('returns silently on updatePreferences for null user', function (): void {
    app(NotificationManager::class)->updatePreferences(null, [
        'security_alerts_email' => true,
    ]);

    expect(true)->toBeTrue();
});

it('returns the channels and preferences together in pageData', function (): void {
    $user = TestUser::create([
        'name' => 'Page User',
        'email' => 'page@example.com',
    ]);

    $data = app(NotificationManager::class)->pageData($user);

    expect($data)->toHaveKeys(['channels', 'preferences', 'inbox', 'unreadCount'])
        ->and($data['channels'])->toHaveCount(2)
        ->and($data['preferences'])->toBe([
            'security_alerts' => ['email' => true, 'in_app' => true],
            'account_updates' => ['email' => false, 'in_app' => true],
            'marketing' => ['email' => false, 'in_app' => false],
            'product_news' => ['email' => false, 'in_app' => true],
        ])
        ->and($data['inbox'])->toBe([])
        ->and($data['unreadCount'])->toBe(0);
});

it('returns an empty inbox when no notifications table exists', function (): void {
    $user = TestUser::create([
        'name' => 'Inbox User',
        'email' => 'inbox@example.com',
    ]);

    $manager = app(NotificationManager::class);

    expect($manager->inbox($user))->toBe([])
        ->and($manager->unreadCount($user))->toBe(0);
});

it('returns inbox notifications when notifications exist in the table', function (): void {
    $user = TestUser::create([
        'name' => 'Notif User',
        'email' => 'notif@example.com',
    ]);

    DB::table('notifications')->insert([
        [
            'id' => (string) Str::uuid(),
            'type' => NewDeviceLoginNotification::class,
            'notifiable_type' => $user->getMorphClass(),
            'notifiable_id' => $user->id,
            'data' => json_encode(['ip' => '1.2.3.4', 'user_agent' => 'Chrome']),
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'id' => (string) Str::uuid(),
            'type' => NewDeviceLoginNotification::class,
            'notifiable_type' => $user->getMorphClass(),
            'notifiable_id' => $user->id,
            'data' => json_encode(['ip' => '5.6.7.8', 'user_agent' => 'Firefox']),
            'read_at' => now(),
            'created_at' => now()->subHour(),
            'updated_at' => now(),
        ],
    ]);

    $manager = app(NotificationManager::class);

    $inbox = $manager->inbox($user);

    expect($inbox)->toHaveCount(2)
        ->and($inbox[0]['is_unread'])->toBeTrue()
        ->and($inbox[1]['is_unread'])->toBeFalse()
        ->and($manager->unreadCount($user))->toBe(1);
});

it('marks a single notification as read', function (): void {
    $user = TestUser::create([
        'name' => 'Mark User',
        'email' => 'mark@example.com',
    ]);

    $id = (string) Str::uuid();

    DB::table('notifications')->insert([
        'id' => $id,
        'type' => 'SomeNotification',
        'notifiable_type' => $user->getMorphClass(),
        'notifiable_id' => $user->id,
        'data' => '{}',
        'read_at' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $manager = app(NotificationManager::class);

    expect($manager->unreadCount($user))->toBe(1);

    $manager->markAsRead($user, $id);

    expect($manager->unreadCount($user))->toBe(0);
});

it('marks all notifications as read', function (): void {
    $user = TestUser::create([
        'name' => 'MarkAll User',
        'email' => 'markall@example.com',
    ]);

    DB::table('notifications')->insert([
        [
            'id' => (string) Str::uuid(),
            'type' => 'SomeNotification',
            'notifiable_type' => $user->getMorphClass(),
            'notifiable_id' => $user->id,
            'data' => '{}',
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'id' => (string) Str::uuid(),
            'type' => 'SomeNotification',
            'notifiable_type' => $user->getMorphClass(),
            'notifiable_id' => $user->id,
            'data' => '{}',
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    $manager = app(NotificationManager::class);

    expect($manager->unreadCount($user))->toBe(2);

    $manager->markAllAsRead($user);

    expect($manager->unreadCount($user))->toBe(0);
});

it('handles null user gracefully for inbox methods', function (): void {
    $manager = app(NotificationManager::class);

    expect($manager->inbox(null))->toBe([])
        ->and($manager->unreadCount(null))->toBe(0);

    $manager->markAsRead(null, 'some-id');
    $manager->markAllAsRead(null);

    expect(true)->toBeTrue();
});
