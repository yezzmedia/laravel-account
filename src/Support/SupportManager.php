<?php

declare(strict_types=1);

namespace YezzMedia\Account\Support;

use Illuminate\Contracts\Auth\Authenticatable;

final class SupportManager
{
    public function __construct(
        private readonly AccountManager $account,
    ) {}

    public function pageData(?Authenticatable $user = null): array
    {
        $user ??= $this->account->currentUser();

        return [
            'links' => $this->resolveLinks(),
        ];
    }

    /**
     * @return list<array{label: string, url: string, icon: string}>
     */
    private function resolveLinks(): array
    {
        $configured = config('account.support.links');

        if (! is_array($configured)) {
            return [];
        }

        if ($configured === []) {
            return $this->defaultLinks();
        }

        $normalized = [];

        foreach ($configured as $link) {
            if (! is_array($link)) {
                continue;
            }

            $label = (string) ($link['label'] ?? '');
            $url = (string) ($link['url'] ?? '');
            $icon = (string) ($link['icon'] ?? 'link');

            if ($label === '' || $url === '') {
                continue;
            }

            $normalized[] = [
                'label' => $label,
                'url' => $url,
                'icon' => $icon,
            ];
        }

        return $normalized;
    }

    /**
     * @return list<array{label: string, url: string, icon: string}>
     */
    private function defaultLinks(): array
    {
        return [
            ['label' => 'Documentation', 'url' => 'https://example.com/docs', 'icon' => 'book'],
            ['label' => 'Report an issue', 'url' => 'https://example.com/issues', 'icon' => 'bug'],
            ['label' => 'Privacy Policy', 'url' => 'https://example.com/privacy', 'icon' => 'shield'],
            ['label' => 'Terms of Service', 'url' => 'https://example.com/terms', 'icon' => 'file'],
        ];
    }
}
