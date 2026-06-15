<?php

declare(strict_types=1);

use YezzMedia\Account\Support\OverviewManager;
use YezzMedia\Account\Tests\Fixtures\TestUser;

it('returns the expected top-level page data shape', function (): void {
    auth()->logout();

    $data = app(OverviewManager::class)->pageData();

    expect($data)->toHaveKeys(['profile', 'security', 'devices', 'activity', 'stats'])
        ->and($data['stats'])->toHaveCount(3);
});

it('reports two-factor status as Inactive when user has no 2fa', function (): void {
    auth()->logout();

    $data = app(OverviewManager::class)->pageData();
    $stats = collect($data['stats'])->keyBy('label');

    expect($stats['Two-Factor']['value'])->toBe('Inactive');
});

it('reports two-factor status as Active when user has 2fa', function (): void {
    $user = TestUser::create([
        'name' => 'TwoFA User',
        'email' => 'twofa@example.com',
        'password' => 'hashed',
        'two_factor_secret' => 'encrypted-secret',
    ]);

    $data = app(OverviewManager::class)->pageData($user);
    $stats = collect($data['stats'])->keyBy('label');

    expect($stats['Two-Factor']['value'])->toBe('Active')
        ->and($stats['Active Sessions']['value'])->toBe('0')
        ->and($stats['Recent Activity']['value'])->toBe('0');
});

it('builds zero baseline stats for fresh users', function (): void {
    $user = TestUser::create([
        'name' => 'New User',
        'email' => 'new@example.com',
    ]);

    $data = app(OverviewManager::class)->pageData($user);
    $stats = collect($data['stats'])->keyBy('label');

    expect($stats)->toHaveCount(3)
        ->and($stats['Active Sessions']['value'])->toBe('0')
        ->and($stats['Recent Activity']['value'])->toBe('0')
        ->and($stats['Active Sessions']['color'])->toBe('text-gray-400')
        ->and($stats['Recent Activity']['color'])->toBe('text-blue-500');
});
