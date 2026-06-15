<?php

declare(strict_types=1);

use YezzMedia\Account\Support\DataExportManager;
use YezzMedia\Account\Tests\Fixtures\TestUser;

it('returns null on generate for null user', function (): void {
    $result = app(DataExportManager::class)->generate(null);

    expect($result)->toBeNull();
});

it('returns empty list for null user', function (): void {
    $result = app(DataExportManager::class)->list(null);

    expect($result)->toBe([]);
});

it('returns null on download for null user', function (): void {
    $result = app(DataExportManager::class)->download(null, 1);

    expect($result)->toBeNull();
});

it('creates a completed export record in the database', function (): void {
    $user = TestUser::create([
        'name' => 'Export User',
        'email' => 'export@example.com',
    ]);

    $result = app(DataExportManager::class)->generate($user, 'json');

    expect($result)->not->toBeNull()
        ->and($result['status'])->toBe('completed')
        ->and($result['format'])->toBe('json')
        ->and($result['file_size'])->toBeGreaterThan(0);
});

it('returns export in the list after generation', function (): void {
    $user = TestUser::create([
        'name' => 'List User',
        'email' => 'list@example.com',
    ]);

    app(DataExportManager::class)->generate($user, 'json');

    $list = app(DataExportManager::class)->list($user);

    expect($list)->toHaveCount(1)
        ->and($list[0]['status'])->toBe('completed')
        ->and($list[0]['format'])->toBe('json');
});

it('supports multiple export formats', function (): void {
    $user = TestUser::create([
        'name' => 'Format User',
        'email' => 'format@example.com',
    ]);

    $json = app(DataExportManager::class)->generate($user, 'json');
    $csv = app(DataExportManager::class)->generate($user, 'csv');

    expect($json['format'])->toBe('json')
        ->and($csv['format'])->toBe('csv');
});

it('generates a downloadable file for completed export', function (): void {
    $user = TestUser::create([
        'name' => 'Download User',
        'email' => 'download@example.com',
    ]);

    $result = app(DataExportManager::class)->generate($user, 'json');

    expect($result['status'])->toBe('completed');

    $path = app(DataExportManager::class)->download($user, $result['id']);

    expect($path)->not->toBeNull()
        ->and(file_exists($path))->toBeTrue()
        ->and(filesize($path))->toBeGreaterThan(0);
});

it('returns null for download of non-existent export', function (): void {
    $user = TestUser::create([
        'name' => 'Missing User',
        'email' => 'missing@example.com',
    ]);

    $path = app(DataExportManager::class)->download($user, 999);

    expect($path)->toBeNull();
});

it('returns only this users exports in the list', function (): void {
    $userA = TestUser::create(['name' => 'User A', 'email' => 'a@example.com']);
    $userB = TestUser::create(['name' => 'User B', 'email' => 'b@example.com']);

    app(DataExportManager::class)->generate($userA, 'json');

    $listA = app(DataExportManager::class)->list($userA);
    $listB = app(DataExportManager::class)->list($userB);

    expect($listA)->toHaveCount(1)
        ->and($listB)->toHaveCount(0);
});

it('collects export data in the expected structure', function (): void {
    $user = TestUser::create([
        'name' => 'Collect User',
        'email' => 'collect@example.com',
    ]);

    $result = app(DataExportManager::class)->generate($user, 'json');

    expect($result)->not->toBeNull();

    $path = app(DataExportManager::class)->download($user, $result['id']);

    // Read the ZIP to verify structure
    $zip = new ZipArchive;
    $zip->open($path);
    $jsonContent = $zip->getFromIndex(0);
    $zip->close();

    $data = json_decode($jsonContent, true);

    expect($data)->toHaveKeys(['exported_at', 'user', 'notification_preferences', 'activity_log', 'connected_accounts', 'sessions'])
        ->and($data['user']['name'])->toBe('Collect User');
});
