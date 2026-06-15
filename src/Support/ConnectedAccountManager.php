<?php

declare(strict_types=1);

namespace YezzMedia\Account\Support;

use Carbon\Carbon;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class ConnectedAccountManager
{
    public function __construct(
        private readonly AccountManager $account,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function pageData(?Authenticatable $user = null): array
    {
        $user ??= $this->account->currentUser();

        if ($user === null) {
            return $this->emptyData();
        }

        $accounts = $this->loadAccounts($user);
        $linkedProviders = array_column($accounts, 'provider');

        return [
            'accounts' => $accounts,
            'available_providers' => array_map(
                static fn (array $provider): array => $provider + ['linked' => in_array($provider['key'], $linkedProviders, true)],
                $this->availableProviders(),
            ),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function loadAccounts(?Authenticatable $user): array
    {
        if ($user === null) {
            return [];
        }

        $userId = $user->getAuthIdentifier();

        if ($userId === null) {
            return [];
        }

        try {
            if (! Schema::hasTable('connected_accounts')) {
                return [];
            }

            $records = DB::table('connected_accounts')
                ->where('user_id', $userId)
                ->orderBy('created_at', 'desc')
                ->get();

            return $records->map(fn (mixed $record): array => [
                'id' => (int) $record->id,
                'provider' => (string) $record->provider,
                'nickname' => $record->nickname,
                'avatar_url' => $record->avatar_url,
                'expires_at' => $record->expires_at,
                'connected_at' => $record->created_at
                    ? Carbon::parse($record->created_at)->diffForHumans()
                    : null,
            ])->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyData(): array
    {
        return [
            'accounts' => [],
            'available_providers' => array_map(
                static fn (array $provider): array => $provider + ['linked' => false],
                $this->availableProviders(),
            ),
        ];
    }

    /**
     * @return list<array{key: string, label: string, icon: string}>
     */
    private function availableProviders(): array
    {
        return [
            ['key' => 'github', 'label' => 'GitHub', 'icon' => 'github'],
            ['key' => 'google', 'label' => 'Google', 'icon' => 'google'],
            ['key' => 'apple', 'label' => 'Apple', 'icon' => 'apple'],
        ];
    }
}
