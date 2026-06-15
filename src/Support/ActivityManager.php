<?php

declare(strict_types=1);

namespace YezzMedia\Account\Support;

use Carbon\Carbon;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Spatie\Activitylog\Contracts\Activity;

final class ActivityManager
{
    public const CATEGORY_ICONS = [
        'security' => 'shield',
        'access' => 'key',
        'connected_account' => 'link',
        'api_token' => 'key',
        'notifications' => 'bell',
        'devices' => 'monitor',
        'ops' => 'sliders',
        'account' => 'activity',
    ];

    public const CATEGORY_COLORS = [
        'security' => 'amber',
        'access' => 'indigo',
        'connected_account' => 'emerald',
        'api_token' => 'gray',
        'notifications' => 'purple',
        'devices' => 'sky',
        'ops' => 'slate',
        'account' => 'blue',
    ];

    public const CATEGORY_LABELS = [
        'security' => 'Security',
        'access' => 'Access',
        'connected_account' => 'Connected account',
        'api_token' => 'API token',
        'notifications' => 'Notifications',
        'devices' => 'Devices',
        'ops' => 'Ops',
        'account' => 'Account',
    ];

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

        $items = $this->fetchActivities($user);

        return [
            'items' => $items,
            'accountActivities' => array_values(array_filter($items, fn (array $item): bool => ($item['category'] ?? '') !== 'security')),
            'securityActivities' => array_values(array_filter($items, fn (array $item): bool => ($item['category'] ?? '') === 'security')),
            'grouped' => $this->groupByDate($items),
            'counts' => $this->countByCategory($items),
            'total' => count($items),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function recentItems(?Authenticatable $user = null, int $limit = 5): array
    {
        $items = $this->fetchActivities($user);

        return array_slice($items, 0, $limit);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchActivities(?Authenticatable $user): array
    {
        $user ??= $this->account->currentUser();

        if ($user === null) {
            return [];
        }

        if (! interface_exists(Activity::class)) {
            return [];
        }

        try {
            $modelClass = config('activitylog.activity_model', \Spatie\Activitylog\Models\Activity::class);

            if (! class_exists($modelClass) || ! is_subclass_of($modelClass, Model::class)) {
                return [];
            }

            if (! Schema::hasTable(app($modelClass)->getTable())) {
                return [];
            }

            $userId = $user->getAuthIdentifier();

            if ($userId === null) {
                return [];
            }

            /** @var Collection $records */
            $records = $modelClass::query()
                ->where(function ($q) use ($user, $userId): void {
                    $q->where('causer_type', $user->getMorphClass())
                        ->where('causer_id', $userId);
                })
                ->orWhere(function ($q) use ($user, $userId): void {
                    $q->where('subject_type', $user->getMorphClass())
                        ->where('subject_id', $userId);
                })
                ->latest()
                ->limit(50)
                ->get();

            return $records->map(fn (mixed $activity): array => [
                'title' => $activity->description ?? 'Unknown activity',
                'detail' => $activity->event ?? '',
                'meta' => $activity->created_at?->diffForHumans() ?? '',
                'category' => $this->categorize($activity),
                'event' => $activity->event,
                'log_name' => $activity->log_name,
                'changed_fields' => $this->changedFields($activity),
                'old' => $activity->properties?->get('old'),
                'new' => $activity->properties?->get('attributes'),
                'created_at' => $activity->created_at,
            ])->all();
        } catch (\Throwable) {
            return [];
        }
    }

    private function categorize(mixed $activity): string
    {
        $logName = mb_strtolower((string) $activity->log_name);
        $description = mb_strtolower((string) $activity->description);
        $event = mb_strtolower((string) $activity->event);

        if (
            str_contains($logName, 'security')
            || str_contains($description, 'password')
            || str_contains($description, 'login')
            || str_contains($description, 'two_factor')
            || str_contains($description, 'recovery')
            || str_contains($description, 'logout')
            || str_contains($description, 'verification')
            || str_contains($event, 'security')
        ) {
            return 'security';
        }

        if (
            str_contains($logName, 'access')
            || str_contains($description, 'permission')
            || str_contains($description, 'role')
        ) {
            return 'access';
        }

        if (
            str_contains($logName, 'connected')
            || str_contains($description, 'provider')
            || str_contains($description, 'oauth')
            || str_contains($description, 'connect')
            || str_contains($description, 'social')
        ) {
            return 'connected_account';
        }

        if (
            str_contains($logName, 'token')
            || str_contains($logName, 'sanctum')
            || str_contains($description, 'api token')
            || str_contains($description, 'personal access')
            || str_contains($event, 'token')
        ) {
            return 'api_token';
        }

        if (
            str_contains($logName, 'notification')
            || str_contains($description, 'notification')
            || str_contains($description, 'preference')
            || str_contains($description, 'alert')
        ) {
            return 'notifications';
        }

        if (
            str_contains($logName, 'device')
            || str_contains($description, 'session')
            || str_contains($description, 'device')
        ) {
            return 'devices';
        }

        if (
            str_contains($logName, 'ops')
            || str_contains($description, 'backup')
            || str_contains($description, 'infrastructure')
            || str_contains($description, 'site')
            || str_contains($description, 'server')
        ) {
            return 'ops';
        }

        return 'account';
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array<string, list<array<string, mixed>>>
     */
    private function groupByDate(array $items): array
    {
        $groups = [];
        $now = Carbon::now();
        $weekStart = $now->copy()->startOfWeek(Carbon::MONDAY);

        foreach ($items as $item) {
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

        $order = ['Today', 'Yesterday', 'This week', 'This month', 'Older'];
        $result = [];

        foreach ($order as $label) {
            if (isset($groups[$label])) {
                $result[$label] = $groups[$label];
            }
        }

        return $result;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array<string, int>
     */
    private function countByCategory(array $items): array
    {
        $counts = [];

        foreach ($items as $item) {
            $cat = $item['category'] ?? 'account';
            $counts[$cat] = ($counts[$cat] ?? 0) + 1;
        }

        return $counts;
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyData(): array
    {
        return [
            'items' => [],
            'accountActivities' => [],
            'securityActivities' => [],
            'grouped' => [],
            'counts' => [],
            'total' => 0,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function changedFields(mixed $activity): ?array
    {
        $changes = $activity->properties?->get('attributes');

        if (is_array($changes)) {
            return $changes;
        }

        return null;
    }
}
