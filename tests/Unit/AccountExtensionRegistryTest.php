<?php

declare(strict_types=1);

use YezzMedia\Account\Support\AccountExtensionRegistry;

it('registers external links via addExternalLink', function (): void {
    $registry = new AccountExtensionRegistry;

    $registry->addExternalLink(
        group: 'Account',
        label: 'Cookie Settings',
        url: '/consent/preferences',
        icon: 'shield',
        sort: 60,
    );

    $links = $registry->getExternalLinks();

    expect($links)->toHaveKey('Account');
    expect($links['Account'])->toHaveCount(1);
    expect($links['Account'][0])->toMatchArray([
        'label' => 'Cookie Settings',
        'icon' => 'shield',
        'url' => '/consent/preferences',
        'sort' => 60,
    ]);
});

it('supports multiple external link groups', function (): void {
    $registry = new AccountExtensionRegistry;

    $registry->addExternalLink(group: 'General', label: 'Link 1', url: '/link1', sort: 10);
    $registry->addExternalLink(group: 'Account', label: 'Link 2', url: '/link2', sort: 20);
    $registry->addExternalLink(group: 'Account', label: 'Link 3', url: '/link3', sort: 30);

    $links = $registry->getExternalLinks();

    expect($links)->toHaveKeys(['General', 'Account']);
    expect($links['General'])->toHaveCount(1);
    expect($links['Account'])->toHaveCount(2);
});

it('uses default icon and sort values', function (): void {
    $registry = new AccountExtensionRegistry;

    $registry->addExternalLink(group: 'Account', label: 'Minimal Link', url: '/minimal');

    $links = $registry->getExternalLinks();
    $link = $links['Account'][0];

    expect($link['icon'])->toBe('grid');
    expect($link['sort'])->toBe(100);
});

it('prevents adding links after seal', function (): void {
    $registry = new AccountExtensionRegistry;
    $registry->seal();

    expect(fn () => $registry->addExternalLink(group: 'Account', label: 'Late', url: '/late'))
        ->toThrow(RuntimeException::class, 'AccountExtensionRegistry is sealed');
});
