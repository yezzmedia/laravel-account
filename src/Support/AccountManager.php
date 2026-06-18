<?php

declare(strict_types=1);

namespace YezzMedia\Account\Support;

use Carbon\Carbon;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Str;
use ReflectionClass;

final class AccountManager
{
    public function currentUser(): ?Authenticatable
    {
        return auth($this->guard())->user();
    }

    /**
     * @return array<string, mixed>
     */
    public function profileSummary(?Authenticatable $user = null): array
    {
        $user ??= $this->currentUser();

        if ($user === null) {
            return $this->emptyProfile();
        }

        $name = (string) data_get($user, 'name', '');
        $email = (string) data_get($user, 'email', '');
        $emailVerifiedAt = data_get($user, 'email_verified_at');
        $createdAt = data_get($user, 'created_at');

        return [
            'name' => $name,
            'email' => $email,
            'initials' => self::initialsFromName($name),
            'avatar_url' => data_get($user, 'avatar_url'),
            'joined_at' => $createdAt,
            'joined_at_human' => $createdAt ? Carbon::parse($createdAt)->isoFormat('MMMM YYYY') : null,
            'email_verified' => $emailVerifiedAt !== null,
        ];
    }

    /**
     * @return array<string, array{label: string, items: list<array{key: string, label: string, icon: string, route: string, sort: int}>}>
     */
    public function navigation(): array
    {
        $prefix = '/'.trim((string) config('account.panel.path', 'account'), '/');
        $groups = [];

        $pageClasses = filament()->getPanel('account')->getPages();

        foreach ($pageClasses as $pageClass) {
            $ref = new ReflectionClass($pageClass);

            if (! $ref->getStaticPropertyValue('shouldRegisterNavigation', true)) {
                continue;
            }

            $group = (string) $ref->getStaticPropertyValue('navigationGroup', 'Other');
            $label = (string) $ref->getStaticPropertyValue('navigationLabel', '');
            $icon = (string) $ref->getStaticPropertyValue('navigationIcon', 'grid');
            $sort = (int) $ref->getStaticPropertyValue('navigationSort', 100);

            $slug = $ref->getStaticPropertyValue('slug');

            if ($slug === null) {
                $route = $prefix.'/'.Str::kebab(class_basename($pageClass));
            } else {
                $slug = (string) $slug;
                $route = $slug === '' ? $prefix : $prefix.'/'.ltrim($slug, '/');
            }

            $groups[$group][] = [
                'key' => $slug,
                'label' => $label ?: Str::headline(class_basename($pageClass)),
                'icon' => $icon,
                'route' => $route,
                'sort' => $sort,
            ];
        }

        $this->mergeExtraNavigationLinks($groups);

        foreach ($groups as &$items) {
            usort($items, static fn (array $a, array $b): int => $a['sort'] <=> $b['sort']);
        }

        $order = ['General', 'Account', 'Integrations', 'Other'];
        $sorted = [];
        foreach ($order as $key) {
            if (isset($groups[$key])) {
                $sorted[$key] = [
                    'label' => $key,
                    'items' => $groups[$key],
                ];
            }
        }

        return $sorted;
    }

    /**
     * @param  array<string, list<array{key: string, label: string, icon: string, route: string, sort: int}>>  $groups
     */
    private function mergeExtraNavigationLinks(array &$groups): void
    {
        $registry = app(AccountExtensionRegistry::class);
        $extras = $registry->getExternalLinks();

        foreach ($extras as $groupKey => $items) {
            foreach ($items as $item) {
                $groups[$groupKey][] = [
                    'key' => Str::slug($item['label']),
                    'label' => $item['label'],
                    'icon' => $item['icon'],
                    'route' => $item['url'],
                    'sort' => $item['sort'],
                ];
            }
        }
    }

    public static function initialsFromName(string $name): string
    {
        $parts = array_values(array_filter(
            explode(' ', trim($name)),
            static fn (string $part): bool => $part !== '',
        ));

        if (count($parts) === 0) {
            return '?';
        }

        $first = mb_strtoupper(mb_substr($parts[0], 0, 1));
        $second = isset($parts[1])
            ? mb_strtoupper(mb_substr($parts[1], 0, 1))
            : '';

        return $first.$second;
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyProfile(): array
    {
        return [
            'name' => '',
            'email' => '',
            'initials' => '?',
            'avatar_url' => null,
            'joined_at' => null,
            'joined_at_human' => null,
            'email_verified' => false,
        ];
    }

    private function guard(): string
    {
        return (string) config('account.panel.guard', 'web');
    }
}
