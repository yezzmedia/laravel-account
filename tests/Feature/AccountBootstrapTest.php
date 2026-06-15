<?php

declare(strict_types=1);

use YezzMedia\Account\AccountPanelProvider;
use YezzMedia\Account\AccountServiceProvider;
use YezzMedia\Account\Support\AccountManager;

it('resolves app config', function (): void {
    expect(config('app.name'))->toBe('YezzMedia')
        ->and(config('app.key'))->not->toBeNull();
});

it('binds AccountManager', function (): void {
    $manager = app(AccountManager::class);
    expect($manager)->toBeInstanceOf(AccountManager::class);
});

it('registers required providers', function (): void {
    $providers = $this->app->getLoadedProviders();
    expect(collect($providers)->keys()->toArray())
        ->toContain(
            AccountServiceProvider::class,
            AccountPanelProvider::class,
        );
});

it('resolve account config', function (): void {
    expect(config('account.panel.guard'))->toBe('web');
});
