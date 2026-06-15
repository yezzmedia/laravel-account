<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use YezzMedia\Account\Support\ConnectedAccountManager;
use YezzMedia\Account\Tests\Fixtures\TestUser;

it('returns no accounts and no linked providers for users with no connections', function (): void {
    $user = TestUser::create([
        'name' => 'Unlinked User',
        'email' => 'unlinked@example.com',
    ]);

    $data = app(ConnectedAccountManager::class)->pageData($user);

    expect($data['accounts'])->toBe([])
        ->and($data['available_providers'])->toHaveCount(3)
        ->and(array_column($data['available_providers'], 'key'))->toBe(['github', 'google', 'apple'])
        ->and(array_column($data['available_providers'], 'linked'))->toBe([false, false, false]);
});

it('returns empty data when no user is provided', function (): void {
    auth()->logout();

    $data = app(ConnectedAccountManager::class)->pageData();

    expect($data['accounts'])->toBe([])
        ->and($data['available_providers'])->toHaveCount(3);
});

it('lists linked accounts without exposing tokens or provider ids', function (): void {
    $user = TestUser::create([
        'name' => 'Connected User',
        'email' => 'connected@example.com',
    ]);

    DB::table('connected_accounts')->insert([
        'user_id' => $user->id,
        'provider' => 'github',
        'provider_user_id' => 'gh-12345',
        'nickname' => 'christian',
        'avatar_url' => 'https://avatars.githubusercontent.com/u/12345',
        'access_token' => 'super-secret-token',
        'refresh_token' => 'super-secret-refresh',
        'expires_at' => null,
        'created_at' => now()->subDay(),
        'updated_at' => now()->subDay(),
    ]);

    $data = app(ConnectedAccountManager::class)->pageData($user);

    expect($data['accounts'])->toHaveCount(1)
        ->and($data['accounts'][0])->toMatchArray([
            'provider' => 'github',
            'nickname' => 'christian',
            'avatar_url' => 'https://avatars.githubusercontent.com/u/12345',
        ])
        ->and($data['accounts'][0])->not->toHaveKeys(['access_token', 'refresh_token', 'provider_user_id'])
        ->and($data['accounts'][0])->toHaveKey('connected_at');

    $providerByKey = collect($data['available_providers'])->keyBy('key');
    expect($providerByKey['github']['linked'])->toBeTrue()
        ->and($providerByKey['google']['linked'])->toBeFalse()
        ->and($providerByKey['apple']['linked'])->toBeFalse();
});

it('marks available providers with the linked flag without exposing internal id field', function (): void {
    $user = TestUser::create([
        'name' => 'Existing User',
        'email' => 'existing@example.com',
    ]);

    DB::table('connected_accounts')->insert([
        'user_id' => $user->id,
        'provider' => 'github',
        'provider_user_id' => 'gh-9999',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $data = app(ConnectedAccountManager::class)->pageData($user);

    $providerByKey = collect($data['available_providers'])->keyBy('key');
    expect($providerByKey['github']['linked'])->toBeTrue()
        ->and($providerByKey['google']['linked'])->toBeFalse()
        ->and($providerByKey['apple']['linked'])->toBeFalse()
        ->and($providerByKey['github'])->not->toHaveKey('access_token');
});
