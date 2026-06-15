<?php

declare(strict_types=1);

use Illuminate\Contracts\Auth\Authenticatable;
use YezzMedia\Account\Support\ProfileManager;
use YezzMedia\Account\Tests\Fixtures\TestUser;

it('returns empty profile data when no user is provided', function (): void {
    auth()->logout();

    $data = app(ProfileManager::class)->pageData();

    expect($data['name'])->toBe('')
        ->and($data['email'])->toBe('')
        ->and($data['initials'])->toBe('?')
        ->and($data['email_verified_at'])->toBeNull()
        ->and($data['sections']['identity'])->toBe([
            'first_name' => null,
            'last_name' => null,
            'display_name' => null,
            'title' => null,
            'company' => null,
        ])
        ->and($data['sections']['address'])->toBe([
            'address_line_1' => null,
            'address_line_2' => null,
            'postal_code' => null,
            'city' => null,
            'state' => null,
            'country_code' => null,
        ])
        ->and($data['sections']['email']['verified'])->toBeFalse();
});

it('returns populated identity section when user has all profile fields', function (): void {
    $user = TestUser::create([
        'name' => 'Christian Scholz',
        'email' => 'admin@example.com',
        'first_name' => 'Christian',
        'last_name' => 'Scholz',
        'display_name' => 'Christian S.',
        'title' => 'Platform Administrator',
        'company' => 'Yezz Media',
    ]);

    $data = app(ProfileManager::class)->pageData($user);

    expect($data['sections']['identity'])->toBe([
        'first_name' => 'Christian',
        'last_name' => 'Scholz',
        'display_name' => 'Christian S.',
        'title' => 'Platform Administrator',
        'company' => 'Yezz Media',
    ]);
});

it('returns populated address section when user has address fields', function (): void {
    $user = TestUser::create([
        'name' => 'Christian Scholz',
        'email' => 'admin@example.com',
        'address_line_1' => 'Friedrichstraße 1',
        'address_line_2' => 'Apt 5',
        'postal_code' => '10117',
        'city' => 'Berlin',
        'state' => 'Berlin',
        'country_code' => 'DE',
    ]);

    $data = app(ProfileManager::class)->pageData($user);

    expect($data['sections']['address'])->toBe([
        'address_line_1' => 'Friedrichstraße 1',
        'address_line_2' => 'Apt 5',
        'postal_code' => '10117',
        'city' => 'Berlin',
        'state' => 'Berlin',
        'country_code' => 'DE',
    ]);
});

it('normalizes empty string values to null in identity section', function (): void {
    $user = TestUser::create([
        'name' => 'Empty User',
        'email' => 'empty@example.com',
        'first_name' => '',
        'last_name' => 'Doe',
    ]);

    $data = app(ProfileManager::class)->pageData($user);

    expect($data['sections']['identity']['first_name'])->toBeNull()
        ->and($data['sections']['identity']['last_name'])->toBe('Doe');
});

it('marks email as verified when email_verified_at is set', function (): void {
    $user = TestUser::create([
        'name' => 'Verified User',
        'email' => 'verified@example.com',
        'email_verified_at' => now(),
    ]);

    $data = app(ProfileManager::class)->pageData($user);

    expect($data['sections']['email']['verified'])->toBeTrue()
        ->and($data['sections']['email']['email'])->toBe('verified@example.com');
});

it('exposes the avatar initials through pageData so views do not need direct class access', function (): void {
    $user = TestUser::create([
        'name' => 'Christian Scholz',
        'email' => 'initials@example.com',
    ]);

    $data = app(ProfileManager::class)->pageData($user);

    expect($data['initials'])->toBe('CS');
});

it('falls back to a question mark for users without a name', function (): void {
    $user = TestUser::create([
        'name' => '',
        'email' => 'no-name@example.com',
    ]);

    $data = app(ProfileManager::class)->pageData($user);

    expect($data['initials'])->toBe('?');
});

it('updates all identity fields and persists them to the database', function (): void {
    $user = TestUser::create(['name' => 'Old', 'email' => 'identity@example.com']);

    app(ProfileManager::class)->update($user, [
        'first_name' => 'John',
        'last_name' => 'Doe',
        'display_name' => 'John D.',
        'job_title' => 'Developer',
        'company' => 'Acme',
    ]);

    $user->refresh();

    expect($user->first_name)->toBe('John')
        ->and($user->last_name)->toBe('Doe')
        ->and($user->display_name)->toBe('John D.')
        ->and($user->title)->toBe('Developer')
        ->and($user->company)->toBe('Acme');
});

it('updates all details fields and persists them to the database', function (): void {
    $user = TestUser::create(['name' => 'Old', 'email' => 'details@example.com']);

    app(ProfileManager::class)->update($user, [
        'bio' => 'Software engineer',
        'phone' => '+49123456789',
        'locale' => 'en',
        'timezone' => 'Europe/Berlin',
    ]);

    $user->refresh();

    expect($user->bio)->toBe('Software engineer')
        ->and($user->phone)->toBe('+49123456789')
        ->and($user->locale)->toBe('en')
        ->and($user->timezone)->toBe('Europe/Berlin');
});

it('updates all address fields and persists them to the database', function (): void {
    $user = TestUser::create(['name' => 'Old', 'email' => 'address@example.com']);

    app(ProfileManager::class)->update($user, [
        'address_line_1' => 'Main Street 1',
        'address_line_2' => 'Floor 3',
        'postal_code' => '10115',
        'city' => 'Berlin',
        'state' => 'Berlin',
        'country_code' => 'DE',
    ]);

    $user->refresh();

    expect($user->address_line_1)->toBe('Main Street 1')
        ->and($user->address_line_2)->toBe('Floor 3')
        ->and($user->postal_code)->toBe('10115')
        ->and($user->city)->toBe('Berlin')
        ->and($user->state)->toBe('Berlin')
        ->and($user->country_code)->toBe('DE');
});

it('accepts null values when updating and persists them as null', function (): void {
    $user = TestUser::create([
        'name' => 'Before',
        'email' => 'normalize@example.com',
        'first_name' => 'John',
        'last_name' => 'Doe',
    ]);

    app(ProfileManager::class)->update($user, [
        'first_name' => null,
        'last_name' => null,
    ]);

    $user->refresh();

    expect($user->first_name)->toBeNull()
        ->and($user->last_name)->toBeNull();
});

it('ignores non-fillable fields such as email and password', function (): void {
    $user = TestUser::create([
        'name' => 'Secure',
        'email' => 'original@example.com',
        'password' => bcrypt('old-password'),
    ]);

    app(ProfileManager::class)->update($user, [
        'email' => 'hacked@example.com',
        'password' => bcrypt('new-password'),
    ]);

    $user->refresh();

    expect($user->email)->toBe('original@example.com')
        ->and($user->password)->not->toBeNull();
});

it('returns silently when a null user is provided to update', function (): void {
    app(ProfileManager::class)->update(null, ['first_name' => 'Test']);

    expect(true)->toBeTrue();
});

it('returns silently when a non-Model Authenticatable is provided to update', function (): void {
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

    app(ProfileManager::class)->update($user, ['first_name' => 'ShouldNotThrow']);

    expect(true)->toBeTrue();
});

it('reports completion stats with all fields filled', function (): void {
    $user = TestUser::create([
        'name' => 'Complete',
        'email' => 'complete@example.com',
        'first_name' => 'John',
        'last_name' => 'Doe',
        'display_name' => 'John D.',
        'title' => 'Dev',
        'company' => 'Acme',
        'phone' => '123',
        'locale' => 'en',
        'timezone' => 'UTC',
        'bio' => 'Hello',
        'address_line_1' => 'Street',
        'address_line_2' => 'Apt',
        'postal_code' => '12345',
        'city' => 'City',
        'state' => 'State',
        'country_code' => 'US',
    ]);

    $data = app(ProfileManager::class)->pageData($user);

    expect($data['completion']['filled'])->toBe(15)
        ->and($data['completion']['total'])->toBe(15)
        ->and($data['completion']['empty_fields'])->toBe([]);
});

it('reports completion stats with some fields empty', function (): void {
    $user = TestUser::create([
        'name' => 'Partial',
        'email' => 'partial@example.com',
        'first_name' => 'John',
    ]);

    $data = app(ProfileManager::class)->pageData($user);

    expect($data['completion']['filled'])->toBe(1)
        ->and($data['completion']['total'])->toBe(15);
});

it('survives a full save-and-mount roundtrip preserving the locale value', function (): void {
    $user = TestUser::create([
        'name' => 'Roundtrip',
        'email' => 'roundtrip@example.com',
    ]);

    app(ProfileManager::class)->update($user, [
        'locale' => 'de',
        'first_name' => 'Hans',
    ]);

    $user->refresh();

    expect($user->locale)->toBe('de');

    $pageData = app(ProfileManager::class)->pageData($user);

    expect($pageData['completion']['filled'])->toBeGreaterThanOrEqual(2);
});
