<?php

declare(strict_types=1);

namespace YezzMedia\Account\Pages;

use Filament\Notifications\Notification;
use Illuminate\Contracts\Auth\Authenticatable;
use YezzMedia\Account\Support\AccountManager;
use YezzMedia\Account\Support\AppearanceManager;

final class AppearancePage extends AccountPage
{
    protected static ?string $slug = 'appearance';

    protected string $view = 'account::pages.appearance';

    protected static \UnitEnum|string|null $navigationGroup = 'Account';

    protected static ?string $navigationLabel = 'Appearance';

    protected static \BackedEnum|string|null $navigationIcon = 'palette';

    protected static ?int $navigationSort = 5;

    public ?array $data = [];

    public function mount(): void
    {
        $pageData = app(AppearanceManager::class)->pageData(
            app(AccountManager::class)->currentUser(),
        );

        $this->data = [
            'theme' => $pageData['theme'] ?? 'system',
        ];
    }

    public function selectTheme(string $theme): void
    {
        $user = app(AccountManager::class)->currentUser();

        app(AppearanceManager::class)->updateTheme($user, $theme);

        $this->data['theme'] = $theme;

        $themeJs = match ($theme) {
            'dark' => "localStorage.setItem('theme','dark'); document.documentElement.classList.add('dark')",
            'light' => "localStorage.setItem('theme','light'); document.documentElement.classList.remove('dark')",
            default => "localStorage.removeItem('theme'); document.documentElement.classList.remove('dark')",
        };

        $this->js($themeJs);

        Notification::make()
            ->success()
            ->title('Theme updated')
            ->body('Your appearance preference has been saved.')
            ->send();

        $this->redirect(url()->previous());
    }

    protected function getPageTitle(): string
    {
        return $this->translate('account.pages.appearance.title', 'Appearance');
    }

    protected function getPageDescription(): string
    {
        return $this->translate('account.pages.appearance.description', 'Choose your preferred color scheme.');
    }

    protected function pageData(?Authenticatable $user = null): array
    {
        return app(AppearanceManager::class)->pageData($user);
    }
}
