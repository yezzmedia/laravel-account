<?php

declare(strict_types=1);

namespace YezzMedia\Account;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use YezzMedia\Account\Pages\ActivitiesPage;
use YezzMedia\Account\Pages\ApiTokensPage;
use YezzMedia\Account\Pages\AppearancePage;
use YezzMedia\Account\Pages\ConnectedAccountsPage;
use YezzMedia\Account\Pages\DevicesPage;
use YezzMedia\Account\Pages\NotificationsPage;
use YezzMedia\Account\Pages\OverviewPage;
use YezzMedia\Account\Pages\PrivacyPage;
use YezzMedia\Account\Pages\ProfilePage;
use YezzMedia\Account\Pages\SecurityPage;
use YezzMedia\UserSupport\Filament\UserSupportAccountPlugin;

final class AccountPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('account')
            ->path('account')
            ->login()
            ->authGuard('web')
            ->navigation(false)
            ->pages([
                OverviewPage::class,
                ProfilePage::class,
                SecurityPage::class,
                DevicesPage::class,
                ActivitiesPage::class,
                PrivacyPage::class,
                NotificationsPage::class,
                ConnectedAccountsPage::class,
                ApiTokensPage::class,
                AppearancePage::class,
            ])
            ->when(class_exists(UserSupportAccountPlugin::class), fn ($p) => $p->plugin(UserSupportAccountPlugin::make()))
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ], isPersistent: true);
    }
}
