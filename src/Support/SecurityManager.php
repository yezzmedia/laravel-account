<?php

declare(strict_types=1);

namespace YezzMedia\Account\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

final class SecurityManager
{
    public function __construct(
        private readonly AccountManager $account,
    ) {}

    public function updatePassword(?Authenticatable $user, string $newPassword): void
    {
        if ($user === null) {
            return;
        }

        if (! $user instanceof Model) {
            return;
        }

        if ($newPassword === '') {
            return;
        }

        $user->password = Hash::make($newPassword);
        $user->save();

        try {
            activity('security')
                ->causedBy($user)
                ->performedOn($user)
                ->event('updated')
                ->log('Password changed');
        } catch (\Throwable) {
            // logging is optional
        }
    }

    /**
     * @param  array<string, mixed>  $preferences
     */
    public function updateAlertPreferences(?Authenticatable $user, array $preferences): void
    {
        if ($user === null) {
            return;
        }

        $channels = ['new_device_login', 'password_changed', 'settings_changed'];

        foreach ($channels as $channel) {
            $enabled = (bool) ($preferences[$channel] ?? false);
            app(NotificationManager::class)->upsertChannelPreference(
                $user, 'security_alerts', $channel, $enabled,
            );
        }

        try {
            activity('notifications')
                ->causedBy($user)
                ->performedOn($user)
                ->withProperties(['attributes' => $preferences])
                ->event('updated')
                ->log('Security alert preferences updated');
        } catch (\Throwable) {
            // logging is optional
        }
    }

    public function regenerateRecoveryCodes(?Authenticatable $user): void
    {
        if ($user === null) {
            return;
        }

        if (! $user instanceof Model) {
            return;
        }

        $codes = collect(range(1, 10))
            ->map(fn () => Str::upper(Str::random(10)))
            ->values()
            ->all();

        $user->two_factor_recovery_codes = encrypt(json_encode($codes));
        $user->save();

        try {
            activity('security')
                ->causedBy($user)
                ->performedOn($user)
                ->event('updated')
                ->log('Recovery codes regenerated');
        } catch (\Throwable) {
            // logging is optional
        }
    }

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
            'password' => [
                'exists' => data_get($user, 'password') !== null,
                'last_changed' => data_get($user, 'updated_at'),
            ],
            'twoFactor' => [
                'enabled' => data_get($user, 'two_factor_secret') !== null,
                'label' => data_get($user, 'two_factor_secret') !== null ? 'Active' : 'Inactive',
                'helper' => 'Add an extra layer of security to your account.',
            ],
            'recoveryCodes' => $this->recoveryCodes($user),
            'loginAlerts' => $this->loginAlerts(),
            'securityScore' => $this->securityScore($user),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyData(): array
    {
        return [
            'password' => ['exists' => false, 'last_changed' => null],
            'twoFactor' => ['enabled' => false, 'label' => 'Inactive', 'helper' => 'Add an extra layer of security to your account.'],
            'recoveryCodes' => [],
            'loginAlerts' => $this->loginAlerts(),
            'securityScore' => ['score' => 25.0, 'label' => 'Weak'],
        ];
    }

    /**
     * @return list<array{label: string, enabled: bool}>
     */
    private function loginAlerts(): array
    {
        return [
            ['label' => 'New device login', 'enabled' => true],
            ['label' => 'Password change', 'enabled' => true],
            ['label' => 'Account settings change', 'enabled' => true],
        ];
    }

    /**
     * @return list<string>
     */
    private function recoveryCodes(?Authenticatable $user): array
    {
        $codes = data_get($user, 'two_factor_recovery_codes');

        if (! is_string($codes) || $codes === '') {
            return [];
        }

        try {
            $decrypted = app(Encrypter::class)->decrypt($codes);
            $decoded = json_decode($decrypted, true);

            if (is_array($decoded)) {
                return array_values(array_filter($decoded, static fn (mixed $code): bool => is_string($code) && $code !== ''));
            }
        } catch (\Throwable) {
        }

        $decoded = json_decode($codes, true);

        if (! is_array($decoded)) {
            return [];
        }

        return array_values(array_filter($decoded, static fn (mixed $code): bool => is_string($code) && $code !== ''));
    }

    /**
     * @return array{score: float, label: string}
     */
    private function securityScore(?Authenticatable $user): array
    {
        $score = 0.0;

        if (data_get($user, 'two_factor_secret') !== null) {
            $score += 50.0;
        }

        $codes = $this->recoveryCodes($user);
        if (count($codes) >= 8) {
            $score += 25.0;
        } elseif (count($codes) >= 1) {
            $score += 12.0;
        }

        $activeAlerts = count(array_filter(
            $this->loginAlerts(),
            static fn (array $alert): bool => (bool) ($alert['enabled'] ?? false),
        ));

        if ($activeAlerts >= 2) {
            $score += 25.0;
        } elseif ($activeAlerts >= 1) {
            $score += 12.0;
        }

        $label = match (true) {
            $score >= 100.0 => 'Strong',
            $score >= 50.0 => 'Moderate',
            default => 'Weak',
        };

        return ['score' => $score, 'label' => $label];
    }
}
