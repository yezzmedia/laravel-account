<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use YezzMedia\Account\Notifications\NewDeviceLoginNotification;
use YezzMedia\Account\Tests\Fixtures\TestUser;

it('stores ip and user agent in database data', function (): void {
    $user = TestUser::create([
        'name' => 'Notif User',
        'email' => 'notif@example.com',
    ]);

    $notification = new NewDeviceLoginNotification('1.2.3.4', 'Mozilla/5.0 Chrome/120');

    $user->notify($notification);

    $record = DB::table('notifications')
        ->where('notifiable_id', $user->id)
        ->first();

    expect($record)->not->toBeNull()
        ->and($record->type)->toBe(NewDeviceLoginNotification::class);

    $data = json_decode($record->data, true);

    expect($data)->toHaveKeys(['title', 'ip', 'user_agent'])
        ->and($data['ip'])->toBe('1.2.3.4')
        ->and($data['title'])->toBe('New device login');
});

it('detects browser and platform from user agent', function (): void {
    $user = TestUser::create([
        'name' => 'UA User',
        'email' => 'ua@example.com',
    ]);

    $notification = new NewDeviceLoginNotification('1.2.3.4', 'Mozilla/5.0 (iPhone) Chrome/120');

    $user->notify($notification);

    $record = DB::table('notifications')
        ->where('notifiable_id', $user->id)
        ->first();

    $data = json_decode($record->data, true);

    expect($data['browser'])->toBe('Chrome')
        ->and($data['platform'])->toBe('iOS')
        ->and($data['device'])->toBe('Mobile');
});

it('includes database channel by default', function (): void {
    $notification = new NewDeviceLoginNotification('1.2.3.4', 'TestAgent');

    $user = TestUser::create([
        'name' => 'Channel User',
        'email' => 'channel@example.com',
    ]);

    $channels = $notification->via($user);

    expect($channels)->toContain('database');
});
