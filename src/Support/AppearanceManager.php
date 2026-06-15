<?php

declare(strict_types=1);

namespace YezzMedia\Account\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

final class AppearanceManager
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

        return [
            'theme' => $this->resolveTheme($user),
            'options' => [
                'themes' => [
                    ['key' => 'system', 'label' => 'System', 'icon' => 'monitor'],
                    ['key' => 'light', 'label' => 'Light', 'icon' => 'sun'],
                    ['key' => 'dark', 'label' => 'Dark', 'icon' => 'moon'],
                ],
            ],
        ];
    }

    public function updateTheme(?Authenticatable $user, string $theme): void
    {
        $theme = in_array($theme, ['system', 'light', 'dark'], true) ? $theme : 'system';

        if ($user === null) {
            return;
        }

        if (! ($user instanceof Model)) {
            return;
        }

        $previous = (string) data_get($user, 'appearance_theme', 'system');

        if ($previous === $theme) {
            return;
        }

        $user->setAttribute('appearance_theme', $theme);
        $user->save();

        try {
            activity('account')
                ->causedBy($user)
                ->performedOn($user)
                ->event('updated')
                ->withProperties([
                    'theme' => $theme,
                    'previous' => $previous,
                ])
                ->log('Appearance theme updated');
        } catch (\Throwable) {
            // logging is optional
        }
    }

    private function resolveTheme(?Authenticatable $user): string
    {
        return (string) data_get($user, 'appearance_theme', 'system');
    }
}
