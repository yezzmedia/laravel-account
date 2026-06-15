<?php

declare(strict_types=1);

namespace YezzMedia\Account\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Laravel\Sanctum\HasApiTokens;

final class ApiTokenManager
{
    public function __construct(
        private readonly AccountManager $account,
    ) {}

    /**
     * @param  array<int, string>  $abilities
     * @return array<string, mixed>
     */
    public function createToken(?Authenticatable $user, string $name, array $abilities = ['*']): array
    {
        if ($user === null) {
            return $this->emptyToken();
        }

        try {
            $token = $user->createToken($name, $abilities);

            try {
                if ($user instanceof Model) {
                    activity('account')
                        ->causedBy($user)
                        ->performedOn($user)
                        ->event('created')
                        ->withProperties(['token_name' => $name, 'token_id' => $token->accessToken->id])
                        ->log('API token created');
                }
            } catch (\Throwable) {
                // logging is optional
            }

            return [
                'id' => $token->accessToken->id,
                'name' => $token->accessToken->name,
                'abilities' => $token->accessToken->abilities,
                'plain_text' => $token->plainTextToken,
            ];
        } catch (\Throwable) {
            return $this->emptyToken();
        }
    }

    public function revokeToken(?Authenticatable $user, int $tokenId): void
    {
        if ($user === null) {
            return;
        }

        try {
            $token = $user->tokens()->find($tokenId);

            if ($token === null) {
                return;
            }

            $name = $token->name;
            $token->delete();

            try {
                if ($user instanceof Model) {
                    activity('account')
                        ->causedBy($user)
                        ->performedOn($user)
                        ->event('deleted')
                        ->withProperties(['token_name' => $name, 'token_id' => $tokenId])
                        ->log('API token revoked');
                }
            } catch (\Throwable) {
                // logging is optional
            }
        } catch (\Throwable) {
            // silently degrade
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function pageData(?Authenticatable $user = null): array
    {
        $user ??= $this->account->currentUser();

        if ($user === null) {
            return $this->emptyData();
        }

        $tokens = [];

        if (trait_exists(HasApiTokens::class)) {
            try {
                if (method_exists($user, 'tokens')) {
                    $tokens = $user->tokens()->orderBy('created_at', 'desc')->get()->map(fn (mixed $token): array => [
                        'id' => $token->id,
                        'name' => $token->name,
                        'abilities' => $token->abilities,
                        'last_used_at' => $token->last_used_at?->diffForHumans(),
                        'created_at' => $token->created_at?->diffForHumans(),
                    ])->all();
                }
            } catch (\Throwable) {
                $tokens = [];
            }
        }

        return [
            'tokens' => $tokens,
            'can_create' => trait_exists(HasApiTokens::class),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyData(): array
    {
        return [
            'tokens' => [],
            'can_create' => trait_exists(HasApiTokens::class),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyToken(): array
    {
        return [
            'id' => null,
            'name' => '',
            'abilities' => [],
            'plain_text' => '',
        ];
    }
}
