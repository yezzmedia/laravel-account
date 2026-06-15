<?php

declare(strict_types=1);

namespace YezzMedia\Account\Support;

use Carbon\Carbon;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class NotificationManager
{
    private const DEFAULT_PREFERENCES = [
        'security_alerts' => ['email' => true, 'in_app' => true],
        'account_updates' => ['email' => false, 'in_app' => true],
        'marketing' => ['email' => false, 'in_app' => false],
        'product_news' => ['email' => false, 'in_app' => true],
    ];

    public function __construct(
        private readonly AccountManager $account,
    ) {}

    public function pageData(?Authenticatable $user = null): array
    {
        $user ??= $this->account->currentUser();

        return [
            'channels' => $this->channels(),
            'preferences' => $this->preferences($user),
            'inbox' => $this->inbox($user, 20),
            'unreadCount' => $this->unreadCount($user),
        ];
    }

    public function channels(): array
    {
        return [
            ['key' => 'email', 'label' => 'Email', 'description' => 'Receive notifications via email'],
            ['key' => 'in_app', 'label' => 'In-App', 'description' => 'Receive notifications within the application'],
        ];
    }

    public function preferences(?Authenticatable $user = null): array
    {
        $user ??= $this->account->currentUser();
        $defaults = self::DEFAULT_PREFERENCES;

        if ($user === null) {
            return $defaults;
        }

        $userId = $user->getAuthIdentifier();

        if ($userId === null) {
            return $defaults;
        }

        try {
            if (! Schema::hasTable('user_notification_preferences')) {
                return $defaults;
            }

            $records = DB::table('user_notification_preferences')
                ->where('user_id', $userId)
                ->get();

            foreach ($records as $record) {
                $category = (string) $record->category;
                $channel = (string) $record->channel;

                if (! isset($defaults[$category])) {
                    $defaults[$category] = [];
                }

                $defaults[$category][$channel] = (bool) $record->enabled;
            }

            return $defaults;
        } catch (\Throwable) {
            return $defaults;
        }
    }

    public function upsertChannelPreference(?Authenticatable $user, string $category, string $channel, bool $enabled): void
    {
        if ($user === null) {
            return;
        }

        $userId = $user->getAuthIdentifier();

        if ($userId === null) {
            return;
        }

        try {
            if (! Schema::hasTable('user_notification_preferences')) {
                return;
            }

            DB::table('user_notification_preferences')->updateOrInsert(
                ['user_id' => $userId, 'category' => $category, 'channel' => $channel],
                ['enabled' => $enabled, 'updated_at' => now()],
            );
        } catch (\Throwable) {
            // silently degrade
        }
    }

    public function updatePreferences(?Authenticatable $user, array $data): void
    {
        if ($user === null) {
            return;
        }

        $categories = array_keys(self::DEFAULT_PREFERENCES);
        $channels = ['email', 'in_app'];

        foreach ($categories as $category) {
            foreach ($channels as $channel) {
                $key = $category.'_'.$channel;
                $enabled = (bool) ($data[$key] ?? false);
                $this->upsertChannelPreference($user, $category, $channel, $enabled);
            }
        }

        try {
            activity('notifications')
                ->causedBy($user)
                ->performedOn($user)
                ->event('updated')
                ->log('Notification preferences updated');
        } catch (\Throwable) {
            // logging is optional
        }
    }

    public function inbox(?Authenticatable $user = null, int $limit = 20): array
    {
        $user ??= $this->account->currentUser();

        if ($user === null) {
            return [];
        }

        $userId = $user->getAuthIdentifier();

        if ($userId === null) {
            return [];
        }

        try {
            if (! Schema::hasTable('notifications')) {
                return [];
            }

            $records = DB::table('notifications')
                ->where('notifiable_id', $userId)
                ->where('notifiable_type', $user->getMorphClass())
                ->orderBy('created_at', 'desc')
                ->limit($limit)
                ->get();

            return $records->map(function (mixed $r): array {
                $data = is_string($r->data) ? (json_decode($r->data, true) ?? []) : [];
                $created = $r->created_at ?? null;

                return [
                    'id' => (string) $r->id,
                    'type' => class_basename((string) $r->type),
                    'data' => $data,
                    'read_at' => $r->read_at,
                    'created_at_diff' => $created ? Carbon::parse($created)->diffForHumans() : '',
                    'is_unread' => $r->read_at === null,
                ];
            })->all();
        } catch (\Throwable) {
            return [];
        }
    }

    public function unreadCount(?Authenticatable $user = null): int
    {
        $user ??= $this->account->currentUser();

        if ($user === null) {
            return 0;
        }

        $userId = $user->getAuthIdentifier();

        if ($userId === null) {
            return 0;
        }

        try {
            if (! Schema::hasTable('notifications')) {
                return 0;
            }

            return DB::table('notifications')
                ->where('notifiable_id', $userId)
                ->where('notifiable_type', $user->getMorphClass())
                ->whereNull('read_at')
                ->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    public function markAsRead(?Authenticatable $user, string $notificationId): void
    {
        if ($user === null) {
            return;
        }

        $userId = $user->getAuthIdentifier();

        if ($userId === null) {
            return;
        }

        try {
            if (! Schema::hasTable('notifications')) {
                return;
            }

            DB::table('notifications')
                ->where('id', $notificationId)
                ->where('notifiable_id', $userId)
                ->where('notifiable_type', $user->getMorphClass())
                ->whereNull('read_at')
                ->update(['read_at' => now()]);
        } catch (\Throwable) {
            // silently degrade
        }
    }

    public function markAllAsRead(?Authenticatable $user): void
    {
        if ($user === null) {
            return;
        }

        $userId = $user->getAuthIdentifier();

        if ($userId === null) {
            return;
        }

        try {
            if (! Schema::hasTable('notifications')) {
                return;
            }

            DB::table('notifications')
                ->where('notifiable_id', $userId)
                ->where('notifiable_type', $user->getMorphClass())
                ->whereNull('read_at')
                ->update(['read_at' => now()]);
        } catch (\Throwable) {
            // silently degrade
        }
    }
}
