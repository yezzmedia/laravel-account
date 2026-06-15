<?php

declare(strict_types=1);

namespace YezzMedia\Account\Install;

use YezzMedia\Account\Support\AccountStoreSetup;
use YezzMedia\Foundation\Data\InstallContext;
use YezzMedia\Foundation\Install\InstallStep;

final class PublishAccountConfigInstallStep implements InstallStep
{
    public function __construct(private readonly AccountStoreSetup $setup) {}

    public function key(): string
    {
        return 'publish_account_config';
    }

    public function package(): string
    {
        return 'yezzmedia/laravel-account';
    }

    public function priority(): int
    {
        return 10;
    }

    public function shouldRun(InstallContext $context): bool
    {
        return $context->refreshPublishedResources || ! $this->setup->configPublished();
    }

    public function handle(InstallContext $context): void
    {
        $this->setup->publishConfig($context->refreshPublishedResources);
    }
}
