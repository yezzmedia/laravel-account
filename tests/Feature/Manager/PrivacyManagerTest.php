<?php

declare(strict_types=1);

use YezzMedia\Account\Support\PrivacyManager;
use YezzMedia\Account\Tests\Fixtures\TestUser;

it('returns full data export and deletion config when both are enabled', function (): void {
    config()->set('account.privacy.exports_enabled', true);
    config()->set('account.privacy.account_deletion_enabled', true);

    $data = app(PrivacyManager::class)->pageData();

    expect($data['dataExport']['enabled'])->toBeTrue()
        ->and($data['dataExport']['formats'])->toBe(['json', 'csv'])
        ->and($data['dataExport']['note'])->toBeString()
        ->and($data['accountDeletion']['enabled'])->toBeTrue()
        ->and($data['accountDeletion']['note'])->toBeString()
        ->and($data['exports'])->toBeArray();
});

it('disables data export when config is false', function (): void {
    config()->set('account.privacy.exports_enabled', false);

    $data = app(PrivacyManager::class)->pageData();

    expect($data['dataExport']['enabled'])->toBeFalse()
        ->and($data['accountDeletion']['enabled'])->toBeTrue();
});

it('disables account deletion when config is false', function (): void {
    config()->set('account.privacy.account_deletion_enabled', false);

    $data = app(PrivacyManager::class)->pageData();

    expect($data['dataExport']['enabled'])->toBeTrue()
        ->and($data['accountDeletion']['enabled'])->toBeFalse();
});

it('returns full payload even when no user is provided', function (): void {
    auth()->logout();

    $data = app(PrivacyManager::class)->pageData();

    expect($data)->toHaveKeys(['dataExport', 'accountDeletion', 'exports']);
});

it('returns silently on export request for null user', function (): void {
    $result = app(PrivacyManager::class)->requestDataExport(null);

    expect($result)->toBeNull();
});

it('returns silently on deletion request for null user', function (): void {
    app(PrivacyManager::class)->requestAccountDeletion(null);

    expect(true)->toBeTrue();
});

it('passes through a provided user without using it', function (): void {
    $user = TestUser::create([
        'name' => 'Privacy User',
        'email' => 'privacy@example.com',
    ]);

    $data = app(PrivacyManager::class)->pageData($user);

    expect($data)->toHaveKeys(['dataExport', 'accountDeletion', 'exports'])
        ->and($data['dataExport']['enabled'])->toBeTrue();
});
