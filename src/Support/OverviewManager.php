<?php

declare(strict_types=1);

namespace YezzMedia\Account\Support;

use Illuminate\Contracts\Auth\Authenticatable;

final class OverviewManager
{
    public function __construct(
        private readonly AccountManager $account,
        private readonly SecurityManager $security,
        private readonly DeviceManager $devices,
        private readonly ActivityManager $activity,
        private readonly ProfileManager $profileManager,
        private readonly ConnectedAccountManager $connectedAccount,
        private readonly NotificationManager $notification,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function pageData(?Authenticatable $user = null): array
    {
        $user ??= $this->account->currentUser();

        $profile = $this->account->profileSummary($user);
        $securityData = $this->security->pageData($user);
        $deviceData = $this->devices->pageData($user);
        $activityData = $this->activity->pageData($user);
        $profileData = $this->profileManager->pageData($user);
        $connectedData = $this->connectedAccount->pageData($user);
        $notificationData = $this->notification->pageData($user);

        return [
            'profile' => $profile,
            'security' => $securityData,
            'devices' => $deviceData,
            'activity' => $activityData,
            'stats' => $this->buildStats($securityData, $deviceData, $activityData),
            'profileCompletion' => $profileData['completion'] ?? ['filled' => 0, 'total' => 0],
            'connectedCount' => count($connectedData['accounts'] ?? []),
            'unreadCount' => (int) ($notificationData['unreadCount'] ?? 0),
        ];
    }

    /**
     * @param  array<string, mixed>  $security
     * @param  array<string, mixed>  $devices
     * @param  array<string, mixed>  $activity
     * @return list<array{label: string, value: string, color: string}>
     */
    private function buildStats(array $security, array $devices, array $activity): array
    {
        $twoFactorLabel = ($security['twoFactor']['enabled'] ?? false) ? 'Active' : 'Inactive';
        $twoFactorColor = ($security['twoFactor']['enabled'] ?? false) ? 'text-emerald-500' : 'text-gray-400';

        $sessionCount = count($devices['sessions'] ?? []);
        $activityCount = count($activity['items'] ?? []);

        return [
            ['label' => 'Two-Factor', 'value' => $twoFactorLabel, 'color' => $twoFactorColor],
            ['label' => 'Active Sessions', 'value' => (string) max(0, $sessionCount), 'color' => $sessionCount > 0 ? 'text-emerald-500' : 'text-gray-400'],
            ['label' => 'Recent Activity', 'value' => (string) max(0, $activityCount), 'color' => 'text-blue-500'],
        ];
    }
}
