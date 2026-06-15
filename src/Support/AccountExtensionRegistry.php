<?php

declare(strict_types=1);

namespace YezzMedia\Account\Support;

use Filament\Facades\Filament;
use YezzMedia\Account\Pages\AccountPage;

final class AccountExtensionRegistry
{
    /** @var array<int, class-string<AccountPage>> */
    private array $pageClasses = [];

    private bool $sealed = false;

    /**
     * @param  class-string<AccountPage>  $pageClass
     */
    public function register(string $pageClass): void
    {
        $this->ensureNotSealed();

        $this->pageClasses[] = $pageClass;

        if ($panel = Filament::getPanel('account')) {
            $panel->pages([$pageClass]);
        }
    }

    /**
     * @return array<int, class-string<AccountPage>>
     */
    public function all(): array
    {
        return $this->pageClasses;
    }

    public function seal(): void
    {
        $this->sealed = true;
    }

    private function ensureNotSealed(): void
    {
        if ($this->sealed) {
            throw new \RuntimeException('AccountExtensionRegistry is sealed — no more extensions can be registered after boot.');
        }
    }
}
