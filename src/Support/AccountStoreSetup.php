<?php

declare(strict_types=1);

namespace YezzMedia\Account\Support;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use YezzMedia\Account\AccountServiceProvider;

/**
 * Owns host-side setup checks and actions for the account runtime.
 */
class AccountStoreSetup
{
    /**
     * @var array<string, bool>|null
     */
    private ?array $requiredResourceStates = null;

    public function configPublished(): bool
    {
        return File::exists(config_path('account.php'));
    }

    public function publishConfig(bool $force = false): void
    {
        if ($this->configPublished() && ! $force) {
            return;
        }

        $arguments = [
            '--provider' => AccountServiceProvider::class,
            '--tag' => 'laravel-account-config',
        ];

        if ($force) {
            $arguments['--force'] = true;
        }

        Artisan::call('vendor:publish', $arguments);
    }

    public function viewsPublished(): bool
    {
        return File::isDirectory(resource_path('views/vendor/laravel-account'));
    }

    public function publishViews(bool $force = false): void
    {
        if ($this->viewsPublished() && ! $force) {
            return;
        }

        $arguments = [
            '--provider' => AccountServiceProvider::class,
            '--tag' => 'laravel-account-views',
        ];

        if ($force) {
            $arguments['--force'] = true;
        }

        Artisan::call('vendor:publish', $arguments);
    }

    public function schemaReady(): bool
    {
        foreach ($this->requiredResourceStates() as $exists) {
            if (! $exists) {
                return false;
            }
        }

        return true;
    }

    public function migrateAccountStore(): void
    {
        $path = $this->resolveMigrationPath();

        if ($path === null) {
            return;
        }

        Artisan::call('migrate', [
            '--force' => true,
            '--path' => $path,
        ]);

        $this->requiredResourceStates = null;
    }

    private function resolveMigrationPath(): ?string
    {
        $package = realpath(__DIR__.'/../../database/migrations');

        if ($package === false) {
            return null;
        }

        return $package;
    }

    /**
     * @return array<string, bool>
     */
    public function requiredResourceStates(): array
    {
        if (is_array($this->requiredResourceStates)) {
            return $this->requiredResourceStates;
        }

        $userColumns = [
            'first_name',
            'last_name',
            'display_name',
            'title',
            'company',
            'locale',
            'timezone',
            'phone',
            'avatar_url',
            'bio',
            'address_line_1',
            'address_line_2',
            'postal_code',
            'city',
            'state',
            'country_code',
        ];

        $states = [
            'users_table' => Schema::hasTable('users'),
            'connected_accounts_table' => Schema::hasTable('connected_accounts'),
            'user_notification_preferences_table' => Schema::hasTable('user_notification_preferences'),
            'personal_access_tokens_table' => Schema::hasTable('personal_access_tokens'),
        ];

        if ($states['users_table']) {
            foreach ($userColumns as $column) {
                $states['users.'.$column] = Schema::hasColumn('users', $column);
            }

            $states['users.appearance_theme'] = Schema::hasColumn('users', 'appearance_theme');
        }

        return $this->requiredResourceStates = $states;
    }

    /**
     * @return array<int, string>
     */
    public function missingResources(): array
    {
        $missing = [];

        foreach ($this->requiredResourceStates() as $resource => $exists) {
            if (! $exists) {
                $missing[] = $resource;
            }
        }

        return $missing;
    }
}
