<?php

declare(strict_types=1);

use Illuminate\Contracts\Auth\Authenticatable;
use YezzMedia\Account\Support\AppearanceManager;
use YezzMedia\Account\Tests\Fixtures\TestUser;

it('returns system theme as the default for anonymous users', function (): void {
    auth()->logout();

    $data = app(AppearanceManager::class)->pageData();

    expect($data['theme'])->toBe('system')
        ->and($data['options']['themes'])->toHaveCount(3)
        ->and(array_column($data['options']['themes'], 'key'))->toBe(['system', 'light', 'dark']);
});

it('returns the user-stored appearance_theme when present', function (): void {
    $user = TestUser::create([
        'name' => 'Dark User',
        'email' => 'dark@example.com',
        'appearance_theme' => 'dark',
    ]);

    expect(app(AppearanceManager::class)->pageData($user)['theme'])->toBe('dark');
});

it('falls back to system when appearance_theme is null', function (): void {
    $user = TestUser::create([
        'name' => 'No Theme User',
        'email' => 'notheme@example.com',
    ]);

    expect(app(AppearanceManager::class)->pageData($user)['theme'])->toBe('system');
});

it('exposes theme icons for system, light and dark', function (): void {
    $data = app(AppearanceManager::class)->pageData();
    $themesByKey = collect($data['options']['themes'])->keyBy('key');

    expect($themesByKey['system']['icon'])->toBe('monitor')
        ->and($themesByKey['light']['icon'])->toBe('sun')
        ->and($themesByKey['dark']['icon'])->toBe('moon');
});

it('persists a new theme via updateTheme', function (): void {
    $user = TestUser::create([
        'name' => 'Theme Tester',
        'email' => 'theme@example.com',
    ]);

    expect($user->appearance_theme)->toBeNull()
        ->and(app(AppearanceManager::class)->pageData($user)['theme'])->toBe('system');

    app(AppearanceManager::class)->updateTheme($user, 'dark');

    $user->refresh();

    expect($user->appearance_theme)->toBe('dark')
        ->and(app(AppearanceManager::class)->pageData($user)['theme'])->toBe('dark');
});

it('falls back to system when an invalid theme is passed', function (): void {
    $user = TestUser::create([
        'name' => 'Invalid Theme',
        'email' => 'invalid@example.com',
        'appearance_theme' => 'light',
    ]);

    app(AppearanceManager::class)->updateTheme($user, 'blurple');

    $user->refresh();

    expect($user->appearance_theme)->toBe('system');
});

it('returns silently when updating theme for a null user', function (): void {
    app(AppearanceManager::class)->updateTheme(null, 'dark');

    expect(true)->toBeTrue();
});

it('returns silently when updating theme for a non-model user', function (): void {
    $user = new class implements Authenticatable
    {
        public function getAuthIdentifierName(): string
        {
            return 'id';
        }

        public function getAuthIdentifier(): ?int
        {
            return 1;
        }

        public function getAuthPasswordName(): string
        {
            return 'password';
        }

        public function getAuthPassword(): string
        {
            return '';
        }

        public function getRememberToken(): string
        {
            return '';
        }

        public function setRememberToken($value): void {}

        public function getRememberTokenName(): string
        {
            return '';
        }
    };

    app(AppearanceManager::class)->updateTheme($user, 'dark');

    expect(true)->toBeTrue();
});
