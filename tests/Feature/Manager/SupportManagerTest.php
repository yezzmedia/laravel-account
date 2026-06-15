<?php

declare(strict_types=1);

use YezzMedia\Account\Support\SupportManager;

it('exposes the page data shape with links', function (): void {
    $data = app(SupportManager::class)->pageData(null);

    expect($data)->toHaveKeys(['links']);
});

it('reads support links from the published config', function (): void {
    config()->set('account.support.links', [
        ['label' => 'Docs', 'url' => 'https://docs.example.com', 'icon' => 'book'],
        ['label' => 'Helpdesk', 'url' => 'https://help.example.com', 'icon' => 'help-circle'],
    ]);

    $data = app(SupportManager::class)->pageData(null);

    expect($data['links'])->toHaveCount(2)
        ->and($data['links'][0])->toBe(['label' => 'Docs', 'url' => 'https://docs.example.com', 'icon' => 'book'])
        ->and($data['links'][1])->toBe(['label' => 'Helpdesk', 'url' => 'https://help.example.com', 'icon' => 'help-circle']);
});

it('returns the package default links when config is an empty array', function (): void {
    config()->set('account.support.links', []);

    $data = app(SupportManager::class)->pageData(null);

    expect($data['links'])->toBe([
        ['label' => 'Documentation', 'url' => 'https://example.com/docs', 'icon' => 'book'],
        ['label' => 'Report an issue', 'url' => 'https://example.com/issues', 'icon' => 'bug'],
        ['label' => 'Privacy Policy', 'url' => 'https://example.com/privacy', 'icon' => 'shield'],
        ['label' => 'Terms of Service', 'url' => 'https://example.com/terms', 'icon' => 'file'],
    ]);
});

it('drops malformed link entries while keeping valid ones', function (): void {
    config()->set('account.support.links', [
        ['label' => 'Valid', 'url' => 'https://valid.example.com', 'icon' => 'book'],
        ['label' => '', 'url' => 'https://missing-label.example.com', 'icon' => 'book'],
        ['label' => 'Missing URL', 'url' => '', 'icon' => 'book'],
        'not-an-array',
        ['label' => 'Also Valid', 'url' => 'https://also-valid.example.com'],
    ]);

    $data = app(SupportManager::class)->pageData(null);

    expect($data['links'])->toHaveCount(2)
        ->and($data['links'][0]['label'])->toBe('Valid')
        ->and($data['links'][1]['label'])->toBe('Also Valid')
        ->and($data['links'][1]['icon'])->toBe('link');
});

it('returns an empty link list when the config entry is not an array', function (): void {
    config()->set('account.support.links', 'invalid-string');

    $data = app(SupportManager::class)->pageData(null);

    expect($data['links'])->toBe([]);
});
