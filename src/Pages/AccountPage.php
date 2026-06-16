<?php

declare(strict_types=1);

namespace YezzMedia\Account\Pages;

use Filament\Pages\Page;
use Illuminate\Contracts\Auth\Authenticatable;
use YezzMedia\Account\Support\AccountManager;

abstract class AccountPage extends Page
{
    protected static string $layout = 'account::pages.surface';

    protected static bool $shouldRegisterNavigation = true;

    abstract protected function getPageTitle(): string;

    abstract protected function getPageDescription(): string;

    abstract protected function pageData(?Authenticatable $user = null): array;

    public static function canAccess(): bool
    {
        return auth(config('account.panel.guard', 'web'))->check();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'pageData' => $this->pageData(app(AccountManager::class)->currentUser()),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getLayoutData(): array
    {
        $manager = app(AccountManager::class);
        $user = $manager->currentUser();

        if ($user !== null) {
            $locale = method_exists($user, 'getAttribute') ? $user->getAttribute('locale') : null;

            if (is_string($locale) && $locale !== '') {
                app()->setLocale($locale);
            }
        }

        return [
            'pageTitle' => $this->getPageTitle(),
            'pageDescription' => $this->getPageDescription(),
            'profileSummary' => $manager->profileSummary($user),
            'navigation' => $manager->navigation(),
        ];
    }

    protected function translate(string $key, string $fallback): string
    {
        return trans()->has($key) ? __($key) : $fallback;
    }

    public function getTitle(): string
    {
        return $this->getPageTitle();
    }
}
