<?php

declare(strict_types=1);

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use YezzMedia\Account\Support\SecurityManager;
use YezzMedia\Account\Tests\Fixtures\TestUser;

it('returns weak default security data when no user is provided', function (): void {
    auth()->logout();

    $data = app(SecurityManager::class)->pageData();

    expect($data['password']['exists'])->toBeFalse()
        ->and($data['twoFactor']['enabled'])->toBeFalse()
        ->and($data['twoFactor']['label'])->toBe('Inactive')
        ->and($data['recoveryCodes'])->toBe([])
        ->and($data['loginAlerts'])->toHaveCount(3)
        ->and($data['securityScore']['label'])->toBe('Weak');
});

it('computes Weak score for users with no hardening enabled', function (): void {
    $user = TestUser::create([
        'name' => 'Plain User',
        'email' => 'plain@example.com',
        'password' => 'hashed',
        'two_factor_secret' => null,
        'two_factor_recovery_codes' => null,
    ]);

    $data = app(SecurityManager::class)->pageData($user);

    expect($data['password']['exists'])->toBeTrue()
        ->and($data['twoFactor']['enabled'])->toBeFalse()
        ->and($data['securityScore']['label'])->toBe('Weak')
        ->and($data['securityScore']['score'])->toBe(25.0);
});

it('computes Moderate score for users with two-factor enabled', function (): void {
    $user = TestUser::create([
        'name' => 'TwoFA User',
        'email' => 'twofa@example.com',
        'password' => 'hashed',
        'two_factor_secret' => 'encrypted-secret',
    ]);

    $data = app(SecurityManager::class)->pageData($user);

    expect($data['twoFactor']['enabled'])->toBeTrue()
        ->and($data['twoFactor']['label'])->toBe('Active')
        ->and($data['securityScore']['label'])->toBe('Moderate')
        ->and($data['securityScore']['score'])->toBe(75.0);
});

it('computes Strong score for users with two-factor and at least 8 recovery codes', function (): void {
    $user = TestUser::create([
        'name' => 'Hardened User',
        'email' => 'strong@example.com',
        'password' => 'hashed',
        'two_factor_secret' => 'encrypted-secret',
        'two_factor_recovery_codes' => json_encode(array_map(
            static fn (int $i): string => 'code-'.$i,
            range(1, 10),
        )),
    ]);

    $data = app(SecurityManager::class)->pageData($user);

    expect($data['recoveryCodes'])->toHaveCount(10)
        ->and($data['securityScore']['label'])->toBe('Strong')
        ->and($data['securityScore']['score'])->toBe(100.0);
});

it('decodes recovery codes stored as raw JSON when not encrypted', function (): void {
    $user = TestUser::create([
        'name' => 'Raw Codes User',
        'email' => 'raw@example.com',
        'password' => 'hashed',
        'two_factor_secret' => 'encrypted-secret',
        'two_factor_recovery_codes' => json_encode(['aaa', 'bbb', 'ccc']),
    ]);

    $data = app(SecurityManager::class)->pageData($user);

    expect($data['recoveryCodes'])->toBe(['aaa', 'bbb', 'ccc']);
});

it('returns empty recovery codes for null or empty storage', function (): void {
    $user = TestUser::create([
        'name' => 'No Codes User',
        'email' => 'nocodes@example.com',
        'password' => 'hashed',
        'two_factor_secret' => 'encrypted-secret',
        'two_factor_recovery_codes' => null,
    ]);

    $data = app(SecurityManager::class)->pageData($user);

    expect($data['recoveryCodes'])->toBe([]);
});

it('persists and hashes a new password', function (): void {
    $user = TestUser::create([
        'name' => 'Password Update',
        'email' => 'password@example.com',
        'password' => bcrypt('old-password'),
    ]);

    app(SecurityManager::class)->updatePassword($user, 'new-secure-password');

    $user->refresh();

    expect(Hash::check('new-secure-password', $user->password))->toBeTrue()
        ->and($user->password)->not->toBeNull();
});

it('ignores empty password string during update', function (): void {
    $user = TestUser::create([
        'name' => 'Empty Password',
        'email' => 'empty@example.com',
        'password' => bcrypt('original'),
    ]);

    app(SecurityManager::class)->updatePassword($user, '');

    $user->refresh();

    expect(Hash::check('original', $user->password))->toBeTrue();
});

it('returns silently when updating password for a null user', function (): void {
    app(SecurityManager::class)->updatePassword(null, 'new-password');

    expect(true)->toBeTrue();
});

it('returns silently when updating password for a non-model user', function (): void {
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

    app(SecurityManager::class)->updatePassword($user, 'new-password');

    expect(true)->toBeTrue();
});

it('persists all three alert preferences', function (): void {
    $user = TestUser::create([
        'name' => 'Alert User',
        'email' => 'alert@example.com',
    ]);

    app(SecurityManager::class)->updateAlertPreferences($user, [
        'new_device_login' => false,
        'password_changed' => true,
        'settings_changed' => false,
    ]);

    $rows = DB::table('user_notification_preferences')
        ->where('user_id', $user->id)
        ->where('category', 'security_alerts')
        ->get()
        ->keyBy('channel');

    expect($rows->has('new_device_login'))->toBeTrue()
        ->and((bool) $rows['new_device_login']->enabled)->toBeFalse()
        ->and((bool) $rows['password_changed']->enabled)->toBeTrue()
        ->and((bool) $rows['settings_changed']->enabled)->toBeFalse();
});

it('returns silently when updating alert preferences for a null user', function (): void {
    app(SecurityManager::class)->updateAlertPreferences(null, [
        'new_device_login' => true,
        'password_changed' => true,
        'settings_changed' => true,
    ]);

    expect(true)->toBeTrue();
});

it('regenerates 10 encrypted recovery codes', function (): void {
    $user = TestUser::create([
        'name' => 'Recovery User',
        'email' => 'recovery@example.com',
        'two_factor_secret' => 'encrypted-secret',
    ]);

    app(SecurityManager::class)->regenerateRecoveryCodes($user);

    $user->refresh();

    expect($user->two_factor_recovery_codes)->not->toBeNull();

    $data = app(SecurityManager::class)->pageData($user);

    expect($data['recoveryCodes'])->toHaveCount(10);
});

it('returns silently when regenerating recovery codes for a null user', function (): void {
    app(SecurityManager::class)->regenerateRecoveryCodes(null);

    expect(true)->toBeTrue();
});
