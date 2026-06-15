<?php

declare(strict_types=1);

namespace YezzMedia\Account\Pages;

use Illuminate\Contracts\Auth\Authenticatable;
use YezzMedia\Account\Support\SupportManager;

final class SupportPage extends AccountPage
{
    protected static ?string $slug = 'support';

    protected string $view = 'account::pages.support';

    protected static \UnitEnum|string|null $navigationGroup = 'Account';

    protected static ?string $navigationLabel = 'Support';

    protected static \BackedEnum|string|null $navigationIcon = 'help-circle';

    protected static ?int $navigationSort = 6;

    protected function getPageTitle(): string
    {
        return $this->translate('account.pages.support.title', 'Help & Support');
    }

    protected function getPageDescription(): string
    {
        return $this->translate('account.pages.support.description', 'Helpful resources and support options.');
    }

    protected function pageData(?Authenticatable $user = null): array
    {
        return app(SupportManager::class)->pageData($user);
    }
}
