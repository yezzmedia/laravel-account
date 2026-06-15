<?php

declare(strict_types=1);

use YezzMedia\Account\Doctor\AccountConfigPublishedCheck;
use YezzMedia\Account\Doctor\AccountSchemaReadyCheck;
use YezzMedia\Account\Doctor\AccountViewsPublishedCheck;
use YezzMedia\Account\Support\AccountStoreSetup;
use YezzMedia\Account\Tests\Fixtures\FakeAccountStoreSetup;

it('warns when the account config has not been published', function (): void {
    $check = new AccountConfigPublishedCheck(new FakeAccountStoreSetup(hasPublishedConfig: false));

    $result = $check->run();

    expect($result->status)->toBe('warning')
        ->and($result->isBlocking)->toBeFalse()
        ->and($result->key)->toBe('account_config_published')
        ->and($result->package)->toBe('yezzmedia/laravel-account');
});

it('passes when the account config is published', function (): void {
    $check = new AccountConfigPublishedCheck(new FakeAccountStoreSetup(hasPublishedConfig: true));

    $result = $check->run();

    expect($result->status)->toBe('passed')
        ->and($result->isBlocking)->toBeFalse();
});

it('warns when the account views are not published', function (): void {
    $check = new AccountViewsPublishedCheck(new FakeAccountStoreSetup(hasPublishedViews: false));

    $result = $check->run();

    expect($result->status)->toBe('warning')
        ->and($result->isBlocking)->toBeFalse()
        ->and($result->key)->toBe('account_views_published')
        ->and($result->package)->toBe('yezzmedia/laravel-account');
});

it('passes when the account views are published', function (): void {
    $check = new AccountViewsPublishedCheck(new FakeAccountStoreSetup(hasPublishedViews: true));

    $result = $check->run();

    expect($result->status)->toBe('passed')
        ->and($result->isBlocking)->toBeFalse();
});

it('blocks when the account schema is not ready', function (): void {
    $check = new AccountSchemaReadyCheck(new FakeAccountStoreSetup(hasReadySchema: false));

    $result = $check->run();

    expect($result->status)->toBe('failed')
        ->and($result->isBlocking)->toBeTrue()
        ->and($result->key)->toBe('account_schema_ready')
        ->and($result->package)->toBe('yezzmedia/laravel-account')
        ->and($result->context['missing_resources'] ?? [])->not->toBeEmpty();
});

it('passes when the account schema is ready', function (): void {
    $check = new AccountSchemaReadyCheck(new FakeAccountStoreSetup(hasReadySchema: true));

    $result = $check->run();

    expect($result->status)->toBe('passed')
        ->and($result->isBlocking)->toBeFalse();
});

it('passes the schema check against the real store setup once the test migrations have run', function (): void {
    $result = app(AccountSchemaReadyCheck::class)->run();

    expect($result->status)->toBe('passed')
        ->and($result->isBlocking)->toBeFalse();
});

it('still uses the real store setup helper through the container', function (): void {
    $check = app(AccountConfigPublishedCheck::class);

    expect($check)->toBeInstanceOf(AccountConfigPublishedCheck::class);

    $reflectedSetup = (new ReflectionClass($check))->getProperty('setup');
    $setup = $reflectedSetup->getValue($check);

    expect($setup)->toBeInstanceOf(AccountStoreSetup::class);
});
