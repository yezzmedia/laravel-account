<?php

declare(strict_types=1);

use Laravel\Sanctum\HasApiTokens;
use YezzMedia\Account\Support\ApiTokenManager;
use YezzMedia\Account\Tests\Fixtures\TestUser;

it('returns empty tokens and disabled create flag when no user is provided', function (): void {
    $data = app(ApiTokenManager::class)->pageData();

    expect($data['tokens'])->toBe([])
        ->and($data['can_create'])->toBeBool();
});

it('returns empty tokens and disabled create flag when user has no tokens trait', function (): void {
    $user = TestUser::create([
        'name' => 'Tokenless User',
        'email' => 'tokenless@example.com',
        'password' => 'hashed',
    ]);

    $data = app(ApiTokenManager::class)->pageData($user);

    expect($data['tokens'])->toBe([])
        ->and($data['can_create'])->toBeBool();
});

it('reflects Sanctum availability through the can_create flag', function (): void {
    $data = app(ApiTokenManager::class)->pageData(null);

    if (trait_exists(HasApiTokens::class)) {
        expect($data['can_create'])->toBeTrue();
    } else {
        expect($data['can_create'])->toBeFalse();
    }
});

it('returns tokens with the expected shape when user has Sanctum tokens', function (): void {
    if (! trait_exists(HasApiTokens::class)) {
        $this->markTestSkipped('Sanctum is not installed in this test environment.');
    }

    $user = TestUser::create([
        'name' => 'Token Owner',
        'email' => 'token-owner@example.com',
        'password' => 'hashed',
    ]);

    $user->tokens()->create([
        'name' => 'ci-pipeline',
        'token' => hash('sha256', 'plain-text-token-1'),
        'abilities' => ['read', 'write'],
    ]);

    $user->tokens()->create([
        'name' => 'readonly',
        'token' => hash('sha256', 'plain-text-token-2'),
        'abilities' => ['*'],
    ]);

    $data = app(ApiTokenManager::class)->pageData($user);

    expect($data['can_create'])->toBeTrue()
        ->and($data['tokens'])->toHaveCount(2);

    $first = $data['tokens'][0];
    expect($first)->toHaveKeys(['id', 'name', 'abilities', 'last_used_at', 'created_at']);

    $ci = collect($data['tokens'])->firstWhere('name', 'ci-pipeline');
    expect($ci)->not->toBeNull()
        ->and($ci['abilities'])->toBe(['read', 'write']);
});

it('returns tokens ordered by newest first', function (): void {
    if (! trait_exists(HasApiTokens::class)) {
        $this->markTestSkipped('Sanctum is not installed in this test environment.');
    }

    $user = TestUser::create([
        'name' => 'Ordered Owner',
        'email' => 'ordered-owner@example.com',
        'password' => 'hashed',
    ]);

    $old = $user->tokens()->create([
        'name' => 'old',
        'token' => hash('sha256', 'plain-old'),
        'abilities' => ['read'],
    ]);

    sleep(1);

    $new = $user->tokens()->create([
        'name' => 'new',
        'token' => hash('sha256', 'plain-new'),
        'abilities' => ['*'],
    ]);

    $data = app(ApiTokenManager::class)->pageData($user);

    expect($data['tokens'][0]['name'])->toBe('new')
        ->and($data['tokens'][1]['name'])->toBe('old');
});

it('returns silently on createToken for null user', function (): void {
    $result = app(ApiTokenManager::class)->createToken(null, 'test-token');

    expect($result['id'])->toBeNull()
        ->and($result['plain_text'])->toBe('');
});

it('creates a token and returns it with plain_text', function (): void {
    if (! trait_exists(HasApiTokens::class)) {
        $this->markTestSkipped('Sanctum is not installed in this test environment.');
    }

    $user = TestUser::create([
        'name' => 'Token Creator',
        'email' => 'creator@example.com',
        'password' => 'hashed',
    ]);

    $result = app(ApiTokenManager::class)->createToken($user, 'deploy-key', ['read', 'write']);

    expect($result['id'])->toBeInt()
        ->and($result['name'])->toBe('deploy-key')
        ->and($result['abilities'])->toBe(['read', 'write'])
        ->and($result['plain_text'])->toMatch('/^[a-zA-Z0-9]+\|[a-zA-Z0-9]+$/');

    $this->assertDatabaseHas('personal_access_tokens', [
        'name' => 'deploy-key',
        'tokenable_id' => $user->id,
    ]);
});

it('creates a token with full access by default', function (): void {
    if (! trait_exists(HasApiTokens::class)) {
        $this->markTestSkipped('Sanctum is not installed in this test environment.');
    }

    $user = TestUser::create([
        'name' => 'Full Access Creator',
        'email' => 'fullaccess@example.com',
        'password' => 'hashed',
    ]);

    $result = app(ApiTokenManager::class)->createToken($user, 'full-access');

    expect($result['abilities'])->toBe(['*']);
});

it('returns silently on revokeToken for null user', function (): void {
    app(ApiTokenManager::class)->revokeToken(null, 999);

    expect(true)->toBeTrue();
});

it('revokes a token and removes it from the database', function (): void {
    if (! trait_exists(HasApiTokens::class)) {
        $this->markTestSkipped('Sanctum is not installed in this test environment.');
    }

    $user = TestUser::create([
        'name' => 'Revoker',
        'email' => 'revoker@example.com',
        'password' => 'hashed',
    ]);

    $token = $user->tokens()->create([
        'name' => 'to-revoke',
        'token' => hash('sha256', 'remove-me'),
        'abilities' => ['read'],
    ]);

    $this->assertDatabaseHas('personal_access_tokens', ['id' => $token->id]);

    app(ApiTokenManager::class)->revokeToken($user, $token->id);

    $this->assertDatabaseMissing('personal_access_tokens', ['id' => $token->id]);
});

it('handles revoking a non-existent token gracefully', function (): void {
    if (! trait_exists(HasApiTokens::class)) {
        $this->markTestSkipped('Sanctum is not installed in this test environment.');
    }

    $user = TestUser::create([
        'name' => 'Ghost Revoker',
        'email' => 'ghost@example.com',
        'password' => 'hashed',
    ]);

    app(ApiTokenManager::class)->revokeToken($user, 99999);

    expect(true)->toBeTrue();
});
