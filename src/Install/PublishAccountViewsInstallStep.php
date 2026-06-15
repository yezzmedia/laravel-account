<?php

declare(strict_types=1);

namespace YezzMedia\Account\Install;

use YezzMedia\Account\Support\AccountStoreSetup;
use YezzMedia\Foundation\Data\InstallContext;
use YezzMedia\Foundation\Install\InstallStep;
use YezzMedia\Foundation\Install\OptionalInstallStep;

final class PublishAccountViewsInstallStep implements InstallStep, OptionalInstallStep
{
    public function __construct(private readonly AccountStoreSetup $setup) {}

    public function key(): string
    {
        return 'publish_account_views';
    }

    public function package(): string
    {
        return 'yezzmedia/laravel-account';
    }

    public function priority(): int
    {
        return 15;
    }

    public function shouldRun(InstallContext $context): bool
    {
        return $context->refreshPublishedResources || ! $this->setup->viewsPublished();
    }

    public function handle(InstallContext $context): void
    {
        $this->setup->publishViews($context->refreshPublishedResources);
    }

    public function isOptional(): bool
    {
        return true;
    }
}
