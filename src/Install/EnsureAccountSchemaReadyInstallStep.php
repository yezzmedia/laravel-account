<?php

declare(strict_types=1);

namespace YezzMedia\Account\Install;

use RuntimeException;
use YezzMedia\Account\Support\AccountStoreSetup;
use YezzMedia\Foundation\Data\InstallContext;
use YezzMedia\Foundation\Install\InstallStep;

final class EnsureAccountSchemaReadyInstallStep implements InstallStep
{
    public function __construct(private readonly AccountStoreSetup $setup) {}

    public function key(): string
    {
        return 'ensure_account_schema_ready';
    }

    public function package(): string
    {
        return 'yezzmedia/laravel-account';
    }

    public function priority(): int
    {
        return 30;
    }

    public function shouldRun(InstallContext $context): bool
    {
        return ! $this->setup->schemaReady();
    }

    public function handle(InstallContext $context): void
    {
        if (! $context->allowMigrations) {
            throw new RuntimeException('The account schema is not ready. Run `php artisan migrate` or rerun `php artisan website:install --migrate`.');
        }

        $this->setup->migrateAccountStore();

        if (! $this->setup->schemaReady()) {
            throw new RuntimeException('The account schema is still not ready after running migrations.');
        }
    }
}
