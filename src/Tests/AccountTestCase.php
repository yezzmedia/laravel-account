<?php

declare(strict_types=1);

namespace YezzMedia\Account\Tests;

use Filament\FilamentServiceProvider;
use Filament\Forms\FormsServiceProvider;
use Filament\Schemas\SchemasServiceProvider;
use Filament\Support\SupportServiceProvider;
use Filament\Tables\TablesServiceProvider;
use Filament\Widgets\WidgetsServiceProvider;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\LivewireServiceProvider;
use YezzMedia\Account\AccountServiceProvider;
use YezzMedia\Account\Tests\Fixtures\TestUser;
use YezzMedia\Foundation\Testing\FoundationTestCase;

abstract class AccountTestCase extends FoundationTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->ensureUsersTableExists();
        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
        $this->loadSanctumMigrations();
    }

    private function loadSanctumMigrations(): void
    {
        $vendor = method_exists($this, 'getBasePath')
            ? $this->getBasePath().'/vendor/laravel/sanctum/database/migrations'
            : base_path('vendor/laravel/sanctum/database/migrations');

        if (is_dir($vendor)) {
            $this->loadMigrationsFrom($vendor);
        }
    }

    protected function getPackageProviders($app): array
    {
        return [
            ...parent::getPackageProviders($app),
            LivewireServiceProvider::class,
            SupportServiceProvider::class,
            SchemasServiceProvider::class,
            FormsServiceProvider::class,
            TablesServiceProvider::class,
            WidgetsServiceProvider::class,
            FilamentServiceProvider::class,
            AccountServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('app.key', 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=');
        $app['config']->set('app.name', 'YezzMedia');
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
        $app['config']->set('auth.providers.users.model', TestUser::class);
        $app['config']->set('account.panel.guard', 'web');
    }

    private function ensureUsersTableExists(): void
    {
        if (Schema::hasTable('users')) {
            return;
        }

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password')->nullable();
            $table->string('first_name', 255)->nullable();
            $table->string('last_name', 255)->nullable();
            $table->string('display_name', 255)->nullable();
            $table->string('title', 150)->nullable();
            $table->string('company', 150)->nullable();
            $table->string('locale', 10)->nullable();
            $table->string('timezone', 100)->nullable();
            $table->string('phone', 50)->nullable();
            $table->text('avatar_url')->nullable();
            $table->text('bio')->nullable();
            $table->string('address_line_1', 255)->nullable();
            $table->string('address_line_2', 255)->nullable();
            $table->string('postal_code', 20)->nullable();
            $table->string('city', 120)->nullable();
            $table->string('state', 120)->nullable();
            $table->char('country_code', 2)->nullable();
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->string('appearance_theme', 20)->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
    }
}
