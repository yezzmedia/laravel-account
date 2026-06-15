<?php

declare(strict_types=1);

use Illuminate\Auth\Events\Login;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use YezzMedia\Account\Notifications\NewDeviceLoginNotification;
use YezzMedia\Account\Tests\Fixtures\TestUser;

beforeEach(function (): void {
    if (! Schema::hasTable('sessions')) {
        Schema::create('sessions', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload')->nullable();
            $table->integer('last_activity')->index();
        });
    }

    $this->user = TestUser::create([
        'name' => 'Session User',
        'email' => 'session@example.com',
    ]);

    DB::table('sessions')->where('user_id', $this->user->id)->delete();
});

afterEach(function (): void {
    DB::table('notifications')
        ->where('notifiable_id', $this->user->id)
        ->delete();
});

it('sends new device notification when logging in from an unknown device', function (): void {
    DB::table('sessions')->insert([
        'id' => Str::random(40),
        'user_id' => $this->user->id,
        'ip_address' => '10.0.0.1',
        'user_agent' => 'Mozilla/5.0 (Windows) Firefox/121',
        'payload' => base64_encode(json_encode([])),
        'last_activity' => time(),
    ]);

    request()->server->set('REMOTE_ADDR', '10.0.0.2');
    request()->headers->set('User-Agent', 'Mozilla/5.0 Chrome/120');

    event(new Login('web', $this->user, false));

    $notificationCount = DB::table('notifications')
        ->where('notifiable_id', $this->user->id)
        ->where('type', NewDeviceLoginNotification::class)
        ->count();

    expect($notificationCount)->toBe(1);
});

it('does NOT send notification when logging in from a known device', function (): void {
    DB::table('sessions')->insert([
        'id' => Str::random(40),
        'user_id' => $this->user->id,
        'ip_address' => '10.0.0.1',
        'user_agent' => 'Mozilla/5.0 Chrome/120',
        'payload' => base64_encode(json_encode([])),
        'last_activity' => time(),
    ]);

    request()->server->set('REMOTE_ADDR', '10.0.0.1');
    request()->headers->set('User-Agent', 'Mozilla/5.0 Chrome/120');

    event(new Login('web', $this->user, false));

    $notificationCount = DB::table('notifications')
        ->where('notifiable_id', $this->user->id)
        ->where('type', NewDeviceLoginNotification::class)
        ->count();

    expect($notificationCount)->toBe(0);
});

it('does NOT send notification on first ever login (no existing sessions)', function (): void {
    request()->server->set('REMOTE_ADDR', '10.0.0.1');
    request()->headers->set('User-Agent', 'Mozilla/5.0 Chrome/120');

    event(new Login('web', $this->user, false));

    $notificationCount = DB::table('notifications')
        ->where('notifiable_id', $this->user->id)
        ->where('type', NewDeviceLoginNotification::class)
        ->count();

    expect($notificationCount)->toBe(0);
});

it('sends notification when IP matches but User-Agent differs', function (): void {
    DB::table('sessions')->insert([
        'id' => Str::random(40),
        'user_id' => $this->user->id,
        'ip_address' => '10.0.0.1',
        'user_agent' => 'Mozilla/5.0 Firefox/121',
        'payload' => base64_encode(json_encode([])),
        'last_activity' => time(),
    ]);

    request()->server->set('REMOTE_ADDR', '10.0.0.1');
    request()->headers->set('User-Agent', 'Mozilla/5.0 Chrome/120');

    event(new Login('web', $this->user, false));

    $notificationCount = DB::table('notifications')
        ->where('notifiable_id', $this->user->id)
        ->where('type', NewDeviceLoginNotification::class)
        ->count();

    expect($notificationCount)->toBe(1);
});
