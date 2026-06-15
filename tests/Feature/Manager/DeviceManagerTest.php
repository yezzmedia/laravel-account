<?php

declare(strict_types=1);

use YezzMedia\Account\Support\DeviceManager;
use YezzMedia\Account\Tests\Fixtures\TestUser;

function deviceManager(): DeviceManager
{
    return app(DeviceManager::class);
}

function decodePayloadViaReflection(string $payload): array
{
    $manager = deviceManager();
    $reflection = new ReflectionMethod($manager, 'decodePayload');
    $reflection->setAccessible(true);

    return $reflection->invoke($manager, $payload);
}

it('returns empty page data when no user is provided', function (): void {
    auth()->logout();

    $data = deviceManager()->pageData();

    expect($data['sessions'])->toBe([])
        ->and($data['currentSession'])->toBeNull()
        ->and($data['otherSessions'])->toBe([])
        ->and($data['driver']['name'])->toBe('array')
        ->and($data['driver']['supports_inventory'])->toBeFalse()
        ->and($data['stats'])->toMatchArray(['total' => 0, 'others' => 0]);
});

it('decodes Laravel 13 json payloads', function (): void {
    $payload = base64_encode(json_encode(['user_agent' => 'Mozilla/5.0 Chrome']));

    expect(decodePayloadViaReflection($payload))->toBe(['user_agent' => 'Mozilla/5.0 Chrome']);
});

it('does not unserialize legacy serialized payloads (security)', function (): void {
    $legacy = serialize(['user_agent' => 'Legacy Agent']);
    $payload = base64_encode($legacy);

    expect(decodePayloadViaReflection($payload))->toBe([]);
});

it('returns empty array for invalid payloads', function (): void {
    expect(decodePayloadViaReflection(base64_encode('not json')))
        ->toBe([]);
});

it('returns empty array for non-base64 payloads', function (): void {
    expect(decodePayloadViaReflection('!!!not base64!!!'))
        ->toBe([]);
});

it('returns empty array for empty base64 input', function (): void {
    expect(decodePayloadViaReflection(base64_encode('')))
        ->toBe([]);
});

it('detects browsers from user agent strings', function (): void {
    $manager = deviceManager();
    $method = new ReflectionMethod($manager, 'detectBrowser');
    $method->setAccessible(true);

    expect($method->invoke($manager, 'Mozilla/5.0 (Windows) Chrome/120'))->toBe('Chrome')
        ->and($method->invoke($manager, 'Mozilla/5.0 Firefox/121'))->toBe('Firefox')
        ->and($method->invoke($manager, 'Mozilla/5.0 Safari/605'))->toBe('Safari')
        ->and($method->invoke($manager, 'Mozilla/5.0 Edg/119'))->toBe('Edge')
        ->and($method->invoke($manager, 'curl/8.4.0'))->toBe('cURL')
        ->and($method->invoke($manager, ''))->toBe('Unknown');
});

it('detects platforms from user agent strings', function (): void {
    $manager = deviceManager();
    $method = new ReflectionMethod($manager, 'detectPlatform');
    $method->setAccessible(true);

    expect($method->invoke($manager, 'Mozilla/5.0 (iPhone)'))->toBe('iOS')
        ->and($method->invoke($manager, 'Mozilla/5.0 (Android)'))->toBe('Android')
        ->and($method->invoke($manager, 'Mozilla/5.0 (Mac OS X)'))->toBe('macOS')
        ->and($method->invoke($manager, 'Mozilla/5.0 (Windows NT 10)'))->toBe('Windows')
        ->and($method->invoke($manager, 'Mozilla/5.0 (X11; Linux)'))->toBe('Linux')
        ->and($method->invoke($manager, 'unknown'))->toBe('Unknown');
});

it('detects device types from user agent strings', function (): void {
    $manager = deviceManager();
    $method = new ReflectionMethod($manager, 'detectDevice');
    $method->setAccessible(true);

    expect($method->invoke($manager, 'Mozilla/5.0 (iPhone)'))->toBe('Mobile')
        ->and($method->invoke($manager, 'Mozilla/5.0 (iPad)'))->toBe('Tablet')
        ->and($method->invoke($manager, 'Mozilla/5.0 (Android)'))->toBe('Tablet')
        ->and($method->invoke($manager, 'Mozilla/5.0 (Android; Mobile)'))->toBe('Mobile')
        ->and($method->invoke($manager, 'Mozilla/5.0 (Windows NT 10)'))->toBe('Desktop')
        ->and($method->invoke($manager, 'unknown'))->toBe('Desktop');
});

it('detects country from IP addresses', function (): void {
    $manager = deviceManager();
    $method = new ReflectionMethod($manager, 'detectCountry');
    $method->setAccessible(true);

    expect($method->invoke($manager, '127.0.0.1'))->toBe('Local')
        ->and($method->invoke($manager, '::1'))->toBe('Local')
        ->and($method->invoke($manager, '10.0.0.5'))->toBe('Private')
        ->and($method->invoke($manager, '192.168.1.5'))->toBe('Private')
        ->and($method->invoke($manager, '172.16.0.5'))->toBe('Private')
        ->and($method->invoke($manager, '172.31.255.255'))->toBe('Private')
        ->and($method->invoke($manager, '8.8.8.8'))->toBe('XX');
});

it('returns Unknown for zero timestamps in relativeTime', function (): void {
    $manager = deviceManager();
    $method = new ReflectionMethod($manager, 'relativeTime');
    $method->setAccessible(true);

    expect($method->invoke($manager, 0))->toBe('Unknown');
});

it('returns silently when logging out other devices for a null user', function (): void {
    app(DeviceManager::class)->logoutOtherDevices(null);

    expect(true)->toBeTrue();
});

it('returns silently when terminating a session for a null user', function (): void {
    app(DeviceManager::class)->terminateSession(null, 'session-id');

    expect(true)->toBeTrue();
});

it('returns silently when terminating a session for a user without a sessions table', function (): void {
    $user = new TestUser([
        'name' => 'Terminate User',
        'email' => 'terminate@example.com',
    ]);

    app(DeviceManager::class)->terminateSession($user, 'some-session-id');

    expect(true)->toBeTrue();
});

it('returns silently when logging out other devices for a user without a sessions table', function (): void {
    $user = new TestUser([
        'name' => 'Session User',
        'email' => 'session@example.com',
    ]);

    app(DeviceManager::class)->logoutOtherDevices($user);

    expect(true)->toBeTrue();
});
