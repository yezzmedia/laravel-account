<?php

declare(strict_types=1);

namespace YezzMedia\Account\Pages;

use Filament\Notifications\Notification;
use Illuminate\Contracts\Auth\Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use YezzMedia\Account\Support\AccountManager;
use YezzMedia\Account\Support\ApiTokenManager;

final class ApiTokensPage extends AccountPage
{
    protected static ?string $slug = 'api-tokens';

    protected string $view = 'account::pages.api-tokens';

    protected static \UnitEnum|string|null $navigationGroup = 'Account';

    protected static ?string $navigationLabel = 'API Tokens';

    protected static \BackedEnum|string|null $navigationIcon = 'key';

    protected static ?int $navigationSort = 4;

    public bool $showCreateForm = false;

    public string $tokenName = '';

    /** @var array<int, string> */
    public array $tokenAbilities = ['*'];

    public ?array $newToken = null;

    protected function getPageTitle(): string
    {
        return $this->translate('account.pages.api_tokens.title', 'API Tokens');
    }

    protected function getPageDescription(): string
    {
        return $this->translate('account.pages.api_tokens.description', 'Personal access tokens for API usage.');
    }

    public function openCreateForm(): void
    {
        $this->showCreateForm = true;
        $this->tokenName = '';
        $this->tokenAbilities = ['*'];
    }

    public function cancelCreate(): void
    {
        $this->showCreateForm = false;
    }

    public function createToken(): void
    {
        if (! trait_exists(HasApiTokens::class)) {
            Notification::make()
                ->danger()
                ->title('Sanctum not available')
                ->body('API token creation requires Laravel Sanctum.')
                ->send();

            return;
        }

        $this->validate([
            'tokenName' => 'required|max:255',
            'tokenAbilities' => 'required|array|min:1',
        ]);

        $user = app(AccountManager::class)->currentUser();

        if ($user === null) {
            return;
        }

        $abilities = $this->tokenAbilities;

        if (in_array('*', $abilities, true)) {
            $abilities = ['*'];
        }

        $result = app(ApiTokenManager::class)->createToken($user, $this->tokenName, $abilities);

        if (! empty($result['plain_text'])) {
            $this->newToken = $result;
            $this->showCreateForm = false;

            Notification::make()
                ->success()
                ->title('Token created')
                ->body('Copy your token now — it won\'t be shown again.')
                ->send();
        }
    }

    public function revokeToken(int $tokenId): void
    {
        $user = app(AccountManager::class)->currentUser();

        if ($user === null) {
            return;
        }

        app(ApiTokenManager::class)->revokeToken($user, $tokenId);

        Notification::make()
            ->success()
            ->title('Token revoked')
            ->body('The API token has been revoked.')
            ->send();
    }

    protected function pageData(?Authenticatable $user = null): array
    {
        return app(ApiTokenManager::class)->pageData($user);
    }
}
