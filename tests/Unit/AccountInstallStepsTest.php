<?php

declare(strict_types=1);

use YezzMedia\Account\Install\EnsureAccountSchemaReadyInstallStep;
use YezzMedia\Account\Install\PublishAccountConfigInstallStep;
use YezzMedia\Account\Install\PublishAccountViewsInstallStep;
use YezzMedia\Account\Support\AccountStoreSetup;
use YezzMedia\Account\Tests\Fixtures\FakeAccountStoreSetup;
use YezzMedia\Foundation\Data\InstallContext;

it('publishes the account config only when it has not been published yet', function (): void {
    $setup = new FakeAccountStoreSetup;
    $step = new PublishAccountConfigInstallStep($setup);

    expect($step->shouldRun(new InstallContext))->toBeTrue();

    $step->handle(new InstallContext);

    expect($setup->calls)->toBe(['publish_account_config'])
        ->and($setup->hasPublishedConfig)->toBeTrue();
});

it('skips the account config publish step when config is already published', function (): void {
    $setup = new FakeAccountStoreSetup(hasPublishedConfig: true);
    $step = new PublishAccountConfigInstallStep($setup);

    expect($step->shouldRun(new InstallContext))->toBeFalse();
});

it('republishes the account config when refresh mode is requested', function (): void {
    $setup = new FakeAccountStoreSetup(hasPublishedConfig: true);
    $step = new PublishAccountConfigInstallStep($setup);

    expect($step->shouldRun(new InstallContext(refreshPublishedResources: true)))->toBeTrue();

    $step->handle(new InstallContext(refreshPublishedResources: true));

    expect($setup->calls)->toBe(['publish_account_config']);
});

it('publishes the account views when none are published yet', function (): void {
    $setup = new FakeAccountStoreSetup;
    $step = new PublishAccountViewsInstallStep($setup);

    expect($step->shouldRun(new InstallContext))->toBeTrue()
        ->and($step->isOptional())->toBeTrue();

    $step->handle(new InstallContext);

    expect($setup->calls)->toBe(['publish_account_views'])
        ->and($setup->hasPublishedViews)->toBeTrue();
});

it('skips publishing the account views when they are already published', function (): void {
    $setup = new FakeAccountStoreSetup(hasPublishedViews: true);
    $step = new PublishAccountViewsInstallStep($setup);

    expect($step->shouldRun(new InstallContext))->toBeFalse();
});

it('requires explicit migration permission before preparing the account schema', function (): void {
    $setup = new FakeAccountStoreSetup;
    $step = new EnsureAccountSchemaReadyInstallStep($setup);

    expect($step->shouldRun(new InstallContext))->toBeTrue();

    expect(fn () => $step->handle(new InstallContext))
        ->toThrow(RuntimeException::class, 'The account schema is not ready. Run `php artisan migrate` or rerun `php artisan website:install --migrate`.');

    $step->handle(new InstallContext(allowMigrations: true));

    expect($setup->calls)->toBe(['migrate_account_store'])
        ->and($setup->hasReadySchema)->toBeTrue();
});

it('skips schema readiness work when the account schema is already ready', function (): void {
    $setup = new FakeAccountStoreSetup(hasReadySchema: true);
    $step = new EnsureAccountSchemaReadyInstallStep($setup);

    expect($step->shouldRun(new InstallContext))->toBeFalse();
});

it('fails clearly when the account schema is still not ready after migration', function (): void {
    $setup = new FakeAccountStoreSetup(migrationSucceeds: false);
    $step = new EnsureAccountSchemaReadyInstallStep($setup);

    expect(fn () => $step->handle(new InstallContext(allowMigrations: true)))
        ->toThrow(RuntimeException::class, 'The account schema is still not ready after running migrations.');
});

it('exposes install steps through the platform package and resolves the real setup helper', function (): void {
    $step = app(PublishAccountConfigInstallStep::class);

    expect($step)->toBeInstanceOf(PublishAccountConfigInstallStep::class);

    app()->forgetInstance(AccountStoreSetup::class);
    $reflectedSetup = (new ReflectionClass($step))->getProperty('setup');
    $setup = $reflectedSetup->getValue($step);

    expect($setup)->toBeInstanceOf(AccountStoreSetup::class);
});
