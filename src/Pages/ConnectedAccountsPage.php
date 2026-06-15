<?php

declare(strict_types=1);

namespace YezzMedia\Account\Pages;

use Illuminate\Contracts\Auth\Authenticatable;
use YezzMedia\Account\Support\ConnectedAccountManager;

final class ConnectedAccountsPage extends AccountPage
{
    protected static ?string $slug = 'connected-accounts';

    protected string $view = 'account::pages.connected-accounts';

    protected static \UnitEnum|string|null $navigationGroup = 'Account';

    protected static ?string $navigationLabel = 'Connected Accounts';

    protected static \BackedEnum|string|null $navigationIcon = 'link';

    protected static ?int $navigationSort = 3;

    protected function getPageTitle(): string
    {
        return $this->translate('account.pages.connected_accounts.title', 'Connected Accounts');
    }

    protected function getPageDescription(): string
    {
        return $this->translate('account.pages.connected_accounts.description', 'Manage linked external social accounts and services.');
    }

    protected function pageData(?Authenticatable $user = null): array
    {
        return app(ConnectedAccountManager::class)->pageData($user);
    }
}
