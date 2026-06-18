<?php

declare(strict_types=1);

namespace YezzMedia\Account;

use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use YezzMedia\Account\Http\Middleware\SetUserLocale;
use YezzMedia\Account\Notifications\NewDeviceLoginNotification;
use YezzMedia\Account\Support\AccountExtensionRegistry;
use YezzMedia\Account\Support\AccountManager;
use YezzMedia\Account\Support\AccountStoreSetup;
use YezzMedia\Account\Support\ActivityManager;
use YezzMedia\Account\Support\ApiTokenManager;
use YezzMedia\Account\Support\AppearanceManager;
use YezzMedia\Account\Support\ConnectedAccountManager;
use YezzMedia\Account\Support\DataExportManager;
use YezzMedia\Account\Support\DeviceManager;
use YezzMedia\Account\Support\NotificationManager;
use YezzMedia\Account\Support\OverviewManager;
use YezzMedia\Account\Support\PrivacyManager;
use YezzMedia\Account\Support\ProfileManager;
use YezzMedia\Account\Support\SecurityManager;
use YezzMedia\Dashboard\Navigation\DashboardUserMenuItem;
use YezzMedia\Dashboard\Navigation\DashboardUserMenuRegistry;
use YezzMedia\Foundation\Support\PlatformPackageRegistrar;

class AccountServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('laravel-account')
            ->hasConfigFile('account')
            ->hasMigration('0001_add_account_user_columns_to_users_table')
            ->hasMigration('0002_add_appearance_preferences_to_users_table')
            ->hasMigration('0003_create_user_notification_preferences_table')
            ->hasMigration('0004_create_connected_accounts_table')
            ->hasMigration('0005_create_personal_access_tokens_table')
            ->hasMigration('0006_create_notifications_table')
            ->hasMigration('0007_create_data_exports_table')
            ->hasViews();
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(AccountStoreSetup::class, fn ($app) => new AccountStoreSetup);

        $this->app->singleton(AccountManager::class, fn ($app) => new AccountManager);
        $this->app->singleton(AccountExtensionRegistry::class, fn ($app) => new AccountExtensionRegistry);
        $this->app->singleton(ActivityManager::class, fn ($app) => new ActivityManager(
            account: $app->make(AccountManager::class),
        ));
        $this->app->singleton(AppearanceManager::class, fn ($app) => new AppearanceManager(
            account: $app->make(AccountManager::class),
        ));
        $this->app->singleton(ApiTokenManager::class, fn ($app) => new ApiTokenManager(
            account: $app->make(AccountManager::class),
        ));
        $this->app->singleton(ConnectedAccountManager::class, fn ($app) => new ConnectedAccountManager(
            account: $app->make(AccountManager::class),
        ));
        $this->app->singleton(DataExportManager::class, fn ($app) => new DataExportManager(
            account: $app->make(AccountManager::class),
            devices: $app->make(DeviceManager::class),
        ));
        $this->app->singleton(DeviceManager::class, fn ($app) => new DeviceManager(
            account: $app->make(AccountManager::class),
        ));
        $this->app->singleton(NotificationManager::class, fn ($app) => new NotificationManager(
            account: $app->make(AccountManager::class),
        ));
        $this->app->singleton(OverviewManager::class, fn ($app) => new OverviewManager(
            account: $app->make(AccountManager::class),
            security: $app->make(SecurityManager::class),
            devices: $app->make(DeviceManager::class),
            activity: $app->make(ActivityManager::class),
            profileManager: $app->make(ProfileManager::class),
            connectedAccount: $app->make(ConnectedAccountManager::class),
            notification: $app->make(NotificationManager::class),
        ));
        $this->app->singleton(PrivacyManager::class, fn ($app) => new PrivacyManager(
            account: $app->make(AccountManager::class),
        ));
        $this->app->singleton(ProfileManager::class, fn ($app) => new ProfileManager(
            account: $app->make(AccountManager::class),
        ));
        $this->app->singleton(SecurityManager::class, fn ($app) => new SecurityManager(
            account: $app->make(AccountManager::class),
        ));

        $this->app->register(AccountPanelProvider::class);
    }

    public function packageBooted(): void
    {
        $this->app->make('router')->pushMiddlewareToGroup('web', SetUserLocale::class);

        if (class_exists(DashboardUserMenuRegistry::class)) {
            $this->app->make(DashboardUserMenuRegistry::class)->add(
                new DashboardUserMenuItem(
                    label: 'User Center',
                    url: url('/account'),
                    icon: 'heroicon-c-user',
                    sort: 10,
                ),
            );
        }

        if ($this->app->runningInConsole()) {
            $this->publishes([
                $this->package->basePath('/../resources/lang') => $this->app->langPath('vendor/laravel-account'),
            ], 'laravel-account-translations');
        }

        $this->loadTranslationsFrom($this->package->basePath('/../resources/lang'), 'account');

        $this->app->make(PlatformPackageRegistrar::class)->register(new AccountPlatformPackage);

        $this->registerActivityLoggers();

        $this->app->booted(function (): void {
            $this->app->make(AccountExtensionRegistry::class)->seal();
        });
    }

    private function registerActivityLoggers(): void
    {
        $events = $this->app->make('events');

        $events->listen(Login::class, function (Login $event): void {
            $request = request();
            $ip = $request?->ip() ?? '0.0.0.0';
            $ua = $request?->userAgent() ?? '';

            try {
                activity('security')
                    ->causedBy($event->user)
                    ->performedOn($event->user)
                    ->withProperties(['ip' => $ip, 'user_agent' => $ua])
                    ->event('login')
                    ->log('User logged in');
            } catch (\Throwable) {
                // logging is optional
            }

            try {
                $user = $event->user;

                if ($user !== null && Schema::hasTable('sessions')) {
                    $userId = $user->getAuthIdentifier();

                    if ($userId !== null) {
                        $existingSessions = DB::table('sessions')
                            ->where('user_id', $userId)
                            ->get();

                        if ($existingSessions->isNotEmpty()) {
                            $isNewDevice = $existingSessions->every(function (mixed $s) use ($ip, $ua): bool {
                                return ((string) $s->ip_address) !== $ip || ((string) $s->user_agent) !== $ua;
                            });

                            if ($isNewDevice) {
                                $user->notify(new NewDeviceLoginNotification($ip, $ua));
                            }
                        }
                    }
                }
            } catch (\Throwable) {
                // notification is optional
            }
        });

        $events->listen(Logout::class, function (Logout $event): void {
            try {
                activity('security')
                    ->causedBy($event->user)
                    ->performedOn($event->user)
                    ->event('logout')
                    ->log('User logged out');
            } catch (\Throwable) {
                // logging is optional
            }
        });

        $events->listen(Failed::class, function (Failed $event): void {
            try {
                $user = $event->user;

                if ($user !== null) {
                    activity('security')
                        ->causedBy($user)
                        ->performedOn($user)
                        ->event('failed')
                        ->log('Login failed');
                }
            } catch (\Throwable) {
                // logging is optional
            }
        });
    }
}
