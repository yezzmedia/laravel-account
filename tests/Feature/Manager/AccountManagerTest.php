<?php

declare(strict_types=1);

use Carbon\Carbon;
use YezzMedia\Account\Support\AccountManager;
use YezzMedia\Account\Tests\Fixtures\TestUser;

it('returns initials from full name', function (): void {
    expect(AccountManager::initialsFromName('Christian Scholz'))->toBe('CS');
});

it('returns initials from single name', function (): void {
    expect(AccountManager::initialsFromName('Christian'))->toBe('C');
});

it('returns question mark for empty name', function (): void {
    expect(AccountManager::initialsFromName(''))->toBe('?')
        ->and(AccountManager::initialsFromName('   '))->toBe('?');
});

it('handles extra whitespace and trailing spaces', function (): void {
    expect(AccountManager::initialsFromName('  Christian  Scholz  '))->toBe('CS');
});

it('handles single-character name parts', function (): void {
    expect(AccountManager::initialsFromName('A B'))->toBe('AB');
});

it('returns empty profile when no user is provided', function (): void {
    $manager = app(AccountManager::class);

    auth()->logout();

    $summary = $manager->profileSummary();

    expect($summary)
        ->toMatchArray([
            'name' => '',
            'email' => '',
            'initials' => '?',
            'avatar_url' => null,
            'joined_at' => null,
            'joined_at_human' => null,
            'email_verified' => false,
        ]);
});

it('returns populated profile when a user is provided', function (): void {
    $user = TestUser::create([
        'name' => 'Christian Scholz',
        'email' => 'admin@example.com',
        'email_verified_at' => now(),
        'created_at' => Carbon::parse('2024-01-15 10:00:00'),
    ]);

    $summary = app(AccountManager::class)->profileSummary($user);

    expect($summary)
        ->name->toBe('Christian Scholz')
        ->email->toBe('admin@example.com')
        ->initials->toBe('CS')
        ->email_verified->toBeTrue()
        ->joined_at_human->toBe('January 2024');
});

it('exposes navigation grouped by General and Account sections', function (): void {
    $navigation = app(AccountManager::class)->navigation();

    expect($navigation)->toHaveKeys(['General', 'Account'])
        ->and($navigation['General']['label'])->toBe('General')
        ->and($navigation['Account']['label'])->toBe('Account')
        ->and($navigation['General']['items'])->toHaveCount(5)
        ->and($navigation['Account']['items'])->toHaveCount(6)
        ->and($navigation['General']['items'][0]['label'])->toBe('Overview')
        ->and($navigation['General']['items'][0]['route'])->toBe('/account')
        ->and($navigation['General']['items'][0]['icon'])->toBe('grid')
        ->and($navigation['General']['items'][2]['label'])->toBe('Security')
        ->and($navigation['General']['items'][2]['route'])->toBe('/account/security-page')
        ->and($navigation['General']['items'][2]['icon'])->toBe('lock')
        ->and($navigation['Account']['items'][4]['label'])->toBe('Appearance')
        ->and($navigation['Account']['items'][5]['label'])->toBe('Support')
        ->and($navigation['Account']['items'][5]['icon'])->toBe('help-circle');
});
