<?php

declare(strict_types=1);

namespace YezzMedia\Account\Pages;

use Carbon\Carbon;
use Illuminate\Contracts\Auth\Authenticatable;
use YezzMedia\Account\Support\AccountManager;
use YezzMedia\Account\Support\ActivityManager;

final class ActivitiesPage extends AccountPage
{
    protected static ?string $slug = 'activity';

    protected string $view = 'account::pages.activity';

    protected static \UnitEnum|string|null $navigationGroup = 'General';

    protected static ?string $navigationLabel = 'Activity';

    protected static \BackedEnum|string|null $navigationIcon = 'activity';

    protected static ?int $navigationSort = 5;

    public ?string $category = null;

    public int $perPage = 10;

    public int $pageNum = 1;

    public function filterByCategory(?string $category): void
    {
        $this->category = $category;
        $this->pageNum = 1;
    }

    public function goToPage(int $page): void
    {
        $this->pageNum = max(1, $page);
    }

    public function updatedPerPage(int $value): void
    {
        $this->pageNum = 1;
    }

    protected function getViewData(): array
    {
        $user = app(AccountManager::class)->currentUser();
        $fullData = app(ActivityManager::class)->pageData($user);
        $allItems = $fullData['items'] ?? [];

        $filteredItems = $this->category !== null
            ? array_values(array_filter($allItems, fn (array $item): bool => ($item['category'] ?? 'account') === $this->category))
            : $allItems;

        $total = count($filteredItems);
        $offset = ($this->pageNum - 1) * $this->perPage;
        $paginatedItems = array_slice($filteredItems, $offset, $this->perPage);
        $totalPages = $total > 0 ? (int) ceil($total / $this->perPage) : 1;

        $now = Carbon::now();
        $weekStart = $now->copy()->startOfWeek(Carbon::MONDAY);
        $groups = [];

        foreach ($paginatedItems as $item) {
            $createdAt = $item['created_at'] ?? null;

            if ($createdAt === null) {
                continue;
            }

            $date = $createdAt instanceof Carbon ? $createdAt : Carbon::parse($createdAt);

            $label = match (true) {
                $date->isToday() => 'Today',
                $date->isYesterday() => 'Yesterday',
                $date->greaterThanOrEqualTo($weekStart) => 'This week',
                $date->greaterThanOrEqualTo($now->copy()->startOfMonth()) => 'This month',
                default => 'Older',
            };

            $groups[$label][] = $item;
        }

        $orderedGroups = [];

        foreach (['Today', 'Yesterday', 'This week', 'This month', 'Older'] as $label) {
            if (isset($groups[$label])) {
                $orderedGroups[$label] = $groups[$label];
            }
        }

        $fullData['grouped'] = $orderedGroups;
        $fullData['currentPage'] = $this->pageNum;
        $fullData['totalPages'] = $totalPages;
        $fullData['total'] = $total;
        $fullData['perPage'] = $this->perPage;
        $fullData['activeCategory'] = $this->category;

        return ['pageData' => $fullData];
    }

    protected function getPageTitle(): string
    {
        return $this->translate('account.pages.activity.title', 'Activity');
    }

    protected function getPageDescription(): string
    {
        return $this->translate('account.pages.activity.description', 'Complete history of actions across all areas of your account.');
    }

    protected function pageData(?Authenticatable $user = null): array
    {
        return app(ActivityManager::class)->pageData($user);
    }
}
