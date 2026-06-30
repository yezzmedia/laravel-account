<?php

declare(strict_types=1);

namespace YezzMedia\Account\Install;

use YezzMedia\Account\Support\AccountStoreSetup;
use YezzMedia\Foundation\Data\InstallContext;
use YezzMedia\Foundation\Install\InstallStep;

final class PublishAccountMigrationsInstallStep implements InstallStep
{
    public function __construct(private readonly AccountStoreSetup $setup) {}

    public function key(): string
    {
        return 'publish_account_migrations';
    }

    public function package(): string
    {
        return 'yezzmedia/laravel-account';
    }

    public function priority(): int
    {
        return 20;
    }

    public function shouldRun(InstallContext $context): bool
    {
        return $context->refreshPublishedResources || ! $this->setup->migrationsPublished();
    }

    public function handle(InstallContext $context): void
    {
        $this->setup->publishMigrations($context->refreshPublishedResources);
    }
}
