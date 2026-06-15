<?php

declare(strict_types=1);

namespace YezzMedia\Account\Pages;

use Illuminate\Contracts\Auth\Authenticatable;
use YezzMedia\Account\Support\OverviewManager;

final class OverviewPage extends AccountPage
{
    protected static ?string $slug = '';

    protected string $view = 'account::pages.overview';

    protected static \UnitEnum|string|null $navigationGroup = 'General';

    protected static ?string $navigationLabel = 'Overview';

    protected static \BackedEnum|string|null $navigationIcon = 'grid';

    protected static ?int $navigationSort = 1;

    protected function getPageTitle(): string
    {
        return $this->translate('account.pages.overview.title', 'Overview');
    }

    protected function getPageDescription(): string
    {
        return $this->translate('account.pages.overview.description', 'Your account at a glance.');
    }

    protected function pageData(?Authenticatable $user = null): array
    {
        return app(OverviewManager::class)->pageData($user);
    }
}
