<?php

declare(strict_types=1);

namespace YezzMedia\Account\Support;

use Illuminate\Contracts\Auth\Authenticatable;

final class PrivacyManager
{
    public function __construct(
        private readonly AccountManager $account,
    ) {}

    public function pageData(?Authenticatable $user = null): array
    {
        $user ??= $this->account->currentUser();

        if ($user === null) {
            return $this->emptyData();
        }

        $exports = app(DataExportManager::class)->list($user);

        return [
            'dataExport' => [
                'enabled' => (bool) config('account.privacy.exports_enabled', true),
                'formats' => config('account.exports.formats', ['json', 'csv']),
                'note' => 'Your data export will be prepared as a downloadable ZIP file.',
            ],
            'accountDeletion' => [
                'enabled' => (bool) config('account.privacy.account_deletion_enabled', true),
                'note' => 'Account deletion is irreversible. All your data will be permanently removed.',
            ],
            'exports' => $exports,
        ];
    }

    public function requestDataExport(?Authenticatable $user): ?array
    {
        if ($user === null) {
            return null;
        }

        try {
            activity('privacy')
                ->causedBy($user)
                ->performedOn($user)
                ->event('export')
                ->log('Data export requested');
        } catch (\Throwable) {
            // logging is optional
        }

        return app(DataExportManager::class)->generate($user);
    }

    public function requestAccountDeletion(?Authenticatable $user): void
    {
        if ($user === null) {
            return;
        }

        try {
            activity('privacy')
                ->causedBy($user)
                ->performedOn($user)
                ->event('deleted')
                ->log('Account deletion requested');
        } catch (\Throwable) {
            // logging is optional
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyData(): array
    {
        return [
            'dataExport' => [
                'enabled' => (bool) config('account.privacy.exports_enabled', true),
                'formats' => config('account.exports.formats', ['json', 'csv']),
                'note' => 'Your data export will be prepared as a downloadable ZIP file.',
            ],
            'accountDeletion' => [
                'enabled' => (bool) config('account.privacy.account_deletion_enabled', true),
                'note' => 'Account deletion is irreversible. All your data will be permanently removed.',
            ],
            'exports' => [],
        ];
    }
}
