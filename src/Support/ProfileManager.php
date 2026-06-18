<?php

declare(strict_types=1);

namespace YezzMedia\Account\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

final class ProfileManager
{
    public function __construct(
        private readonly AccountManager $account,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function pageData(?Authenticatable $user = null): array
    {
        $user ??= $this->account->currentUser();

        if ($user === null) {
            return $this->emptyData();
        }

        return [
            'name' => $user->name ?? '',
            'email' => $user->email ?? '',
            'initials' => AccountManager::initialsFromName((string) ($user->name ?? '')),
            'avatar_url' => data_get($user, 'avatar_url'),
            'email_verified_at' => data_get($user, 'email_verified_at'),
            'created_at' => data_get($user, 'created_at'),
            'sections' => [
                'identity' => $this->identitySection($user),
                'details' => $this->detailsSection($user),
                'address' => $this->addressSection($user),
                'email' => $this->emailSection($user),
            ],
            'completion' => $this->completionData($user),
        ];
    }

    /**
     * @return array{filled: int, total: int, empty_fields: list<array{key: string, label: string, section: string}>}
     */
    private function completionData(Authenticatable $user): array
    {
        $fields = [
            ['key' => 'first_name', 'label' => 'First name', 'section' => 'identity'],
            ['key' => 'last_name', 'label' => 'Last name', 'section' => 'identity'],
            ['key' => 'display_name', 'label' => 'Display name', 'section' => 'identity'],
            ['key' => 'title', 'label' => 'Job title', 'section' => 'identity'],
            ['key' => 'company', 'label' => 'Company', 'section' => 'identity'],
            ['key' => 'bio', 'label' => 'Bio', 'section' => 'details'],
            ['key' => 'phone', 'label' => 'Phone', 'section' => 'details'],
            ['key' => 'locale', 'label' => 'Language', 'section' => 'details'],
            ['key' => 'timezone', 'label' => 'Timezone', 'section' => 'details'],
            ['key' => 'address_line_1', 'label' => 'Address line 1', 'section' => 'address'],
            ['key' => 'address_line_2', 'label' => 'Address line 2', 'section' => 'address'],
            ['key' => 'postal_code', 'label' => 'Postal code', 'section' => 'address'],
            ['key' => 'city', 'label' => 'City', 'section' => 'address'],
            ['key' => 'state', 'label' => 'State/Region', 'section' => 'address'],
            ['key' => 'country_code', 'label' => 'Country', 'section' => 'address'],
        ];

        $emptyFields = [];
        $filled = 0;

        foreach ($fields as $field) {
            $value = data_get($user, $field['key']);
            $isFilled = is_string($value) && $value !== '';

            if ($isFilled) {
                $filled++;
            } else {
                $emptyFields[] = $field;
            }
        }

        return [
            'filled' => $filled,
            'total' => count($fields),
            'empty_fields' => $emptyFields,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(?Authenticatable $user, array $data): void
    {
        if ($user === null) {
            return;
        }

        if (! $user instanceof Model) {
            return;
        }

        $fillable = [
            'first_name', 'last_name', 'display_name', 'company',
            'phone', 'locale', 'timezone', 'bio',
            'address_line_1', 'address_line_2', 'postal_code', 'city', 'state',
            'country_code', 'avatar_url',
        ];

        $mapped = Arr::only($data, $fillable);

        // Map form field job_title → DB column title
        if (array_key_exists('job_title', $data)) {
            $mapped['title'] = $data['job_title'];
        }

        $old = [];
        foreach ($mapped as $key => $value) {
            $old[$key] = $user->getAttribute($key);
            $user->setAttribute($key, $value);
        }

        $user->save();

        try {
            activity('account')
                ->causedBy($user)
                ->performedOn($user)
                ->withProperties(['attributes' => $mapped, 'old' => $old])
                ->event('updated')
                ->log('Profile updated');
        } catch (\Throwable) {
            // logging is optional
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function identitySection(Authenticatable $user): array
    {
        return [
            'first_name' => $this->getProfileField($user, 'first_name'),
            'last_name' => $this->getProfileField($user, 'last_name'),
            'display_name' => $this->getProfileField($user, 'display_name'),
            'title' => $this->getProfileField($user, 'title'),
            'company' => $this->getProfileField($user, 'company'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function detailsSection(Authenticatable $user): array
    {
        return [
            'bio' => $this->getProfileField($user, 'bio'),
            'phone' => $this->getProfileField($user, 'phone'),
            'locale' => $this->getProfileField($user, 'locale'),
            'timezone' => $this->getProfileField($user, 'timezone'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function emailSection(Authenticatable $user): array
    {
        return [
            'email' => $user->email ?? '',
            'verified' => data_get($user, 'email_verified_at') !== null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function addressSection(Authenticatable $user): array
    {
        return [
            'address_line_1' => $this->getProfileField($user, 'address_line_1'),
            'address_line_2' => $this->getProfileField($user, 'address_line_2'),
            'postal_code' => $this->getProfileField($user, 'postal_code'),
            'city' => $this->getProfileField($user, 'city'),
            'state' => $this->getProfileField($user, 'state'),
            'country_code' => $this->getProfileField($user, 'country_code'),
        ];
    }

    private function getProfileField(Authenticatable $user, string $field): mixed
    {
        $value = data_get($user, $field);

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyData(): array
    {
        return [
            'name' => '',
            'email' => '',
            'initials' => '?',
            'email_verified_at' => null,
            'created_at' => null,
            'sections' => [
                'identity' => ['first_name' => null, 'last_name' => null, 'display_name' => null, 'title' => null, 'company' => null],
                'details' => ['bio' => null, 'phone' => null, 'locale' => null, 'timezone' => null],
                'address' => ['address_line_1' => null, 'address_line_2' => null, 'postal_code' => null, 'city' => null, 'state' => null, 'country_code' => null],
                'email' => ['email' => '', 'verified' => false],
            ],
            'completion' => ['filled' => 0, 'total' => 15, 'empty_fields' => [
                ['key' => 'first_name', 'label' => 'First name', 'section' => 'identity'],
                ['key' => 'last_name', 'label' => 'Last name', 'section' => 'identity'],
                ['key' => 'display_name', 'label' => 'Display name', 'section' => 'identity'],
                ['key' => 'title', 'label' => 'Job title', 'section' => 'identity'],
                ['key' => 'company', 'label' => 'Company', 'section' => 'identity'],
                ['key' => 'bio', 'label' => 'Bio', 'section' => 'details'],
                ['key' => 'phone', 'label' => 'Phone', 'section' => 'details'],
                ['key' => 'locale', 'label' => 'Language', 'section' => 'details'],
                ['key' => 'timezone', 'label' => 'Timezone', 'section' => 'details'],
                ['key' => 'address_line_1', 'label' => 'Address line 1', 'section' => 'address'],
                ['key' => 'address_line_2', 'label' => 'Address line 2', 'section' => 'address'],
                ['key' => 'postal_code', 'label' => 'Postal code', 'section' => 'address'],
                ['key' => 'city', 'label' => 'City', 'section' => 'address'],
                ['key' => 'state', 'label' => 'State/Region', 'section' => 'address'],
                ['key' => 'country_code', 'label' => 'Country', 'section' => 'address'],
            ]],
        ];
    }
}
