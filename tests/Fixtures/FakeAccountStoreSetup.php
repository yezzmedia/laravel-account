<?php

declare(strict_types=1);

namespace YezzMedia\Account\Tests\Fixtures;

use YezzMedia\Account\Support\AccountStoreSetup;

class FakeAccountStoreSetup extends AccountStoreSetup
{
    /**
     * @var array<int, string>
     */
    public array $calls = [];

    public function __construct(
        public bool $hasPublishedConfig = false,
        public bool $hasPublishedViews = false,
        public bool $hasReadySchema = false,
        public bool $migrationSucceeds = true,
    ) {}

    public function configPublished(): bool
    {
        return $this->hasPublishedConfig;
    }

    public function publishConfig(bool $force = false): void
    {
        $this->calls[] = 'publish_account_config';
        $this->hasPublishedConfig = true;
    }

    public function viewsPublished(): bool
    {
        return $this->hasPublishedViews;
    }

    public function publishViews(bool $force = false): void
    {
        $this->calls[] = 'publish_account_views';
        $this->hasPublishedViews = true;
    }

    public function schemaReady(): bool
    {
        return $this->hasReadySchema;
    }

    public function migrateAccountStore(): void
    {
        $this->calls[] = 'migrate_account_store';

        if ($this->migrationSucceeds) {
            $this->hasReadySchema = true;
        }
    }

    /**
     * @return array<string, bool>
     */
    public function requiredResourceStates(): array
    {
        return [
            'users_table' => $this->hasReadySchema,
            'connected_accounts_table' => $this->hasReadySchema,
            'user_notification_preferences_table' => $this->hasReadySchema,
            'personal_access_tokens_table' => $this->hasReadySchema,
        ];
    }

    /**
     * @return array<int, string>
     */
    public function missingResources(): array
    {
        return $this->hasReadySchema ? [] : ['users_table', 'connected_accounts_table'];
    }
}
