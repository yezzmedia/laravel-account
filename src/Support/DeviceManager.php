<?php

declare(strict_types=1);

namespace YezzMedia\Account\Support;

use Carbon\Carbon;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class DeviceManager
{
    public function __construct(
        private readonly AccountManager $account,
    ) {}

    public function terminateSession(?Authenticatable $user, string $sessionId): void
    {
        if ($user === null) {
            return;
        }

        $userId = $user->getAuthIdentifier();

        if ($userId === null) {
            return;
        }

        try {
            if (! Schema::hasTable('sessions')) {
                return;
            }

            DB::table('sessions')
                ->where('user_id', $userId)
                ->where('id', $sessionId)
                ->delete();
        } catch (\Throwable) {
            // silently degrade
        }

        try {
            if ($user instanceof Model) {
                activity('devices')
                    ->causedBy($user)
                    ->performedOn($user)
                    ->withProperties(['session_id' => $sessionId])
                    ->event('deleted')
                    ->log('Device session terminated');
            }
        } catch (\Throwable) {
            // logging is optional
        }
    }

    public function logoutOtherDevices(?Authenticatable $user): void
    {
        if ($user === null) {
            return;
        }

        $userId = $user->getAuthIdentifier();

        if ($userId === null) {
            return;
        }

        $currentId = session()->getId();

        try {
            if (! Schema::hasTable('sessions')) {
                return;
            }

            DB::table('sessions')
                ->where('user_id', $userId)
                ->where('id', '!=', $currentId)
                ->delete();
        } catch (\Throwable) {
            // silently degrade
        }

        try {
            if ($user instanceof Model) {
                activity('devices')
                    ->causedBy($user)
                    ->performedOn($user)
                    ->event('deleted')
                    ->log('All other devices logged out');
            }
        } catch (\Throwable) {
            // logging is optional
        }
    }

    public function pageData(?Authenticatable $user = null): array
    {
        $user ??= $this->account->currentUser();

        if ($user === null) {
            return $this->emptyData();
        }

        $driver = config('session.driver', 'file');
        $supportsInventory = $driver === 'database';

        $sessions = $supportsInventory ? $this->fetchSessions($user) : [];

        $currentSession = null;
        $otherSessions = [];

        if ($supportsInventory) {
            $currentId = session()->getId();
            $currentSession = collect($sessions)->firstWhere('id', $currentId);
            $otherSessions = collect($sessions)->where('id', '!==', $currentId)->values()->all();
        }

        return [
            'sessions' => $sessions,
            'currentSession' => $currentSession,
            'otherSessions' => $otherSessions,
            'driver' => [
                'name' => $driver,
                'supports_inventory' => $supportsInventory,
            ],
            'stats' => [
                'total' => count($sessions),
                'others' => count($otherSessions),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyData(): array
    {
        return [
            'sessions' => [],
            'currentSession' => null,
            'otherSessions' => [],
            'driver' => [
                'name' => config('session.driver', 'file'),
                'supports_inventory' => false,
            ],
            'stats' => [
                'total' => 0,
                'others' => 0,
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchSessions(?Authenticatable $user): array
    {
        if ($user === null) {
            return [];
        }

        try {
            $userId = $user->getAuthIdentifier();

            if ($userId === null) {
                return [];
            }

            $records = DB::table('sessions')
                ->where('user_id', $userId)
                ->orderBy('last_activity', 'desc')
                ->get();

            return $records->map(function (mixed $record): array {
                $payload = is_string($record->payload ?? null)
                    ? $this->decodePayload($record->payload)
                    : [];

                $ua = $payload['user_agent'] ?? $record->user_agent ?? '';

                return [
                    'id' => (string) $record->id,
                    'ip' => (string) $record->ip_address,
                    'user_agent' => (string) $ua,
                    'last_activity' => $record->last_activity ?? 0,
                    'last_active' => $this->relativeTime($record->last_activity ?? 0),
                    'browser' => $this->detectBrowser((string) $ua),
                    'platform' => $this->detectPlatform((string) $ua),
                    'device' => $this->detectDevice((string) $ua),
                    'country' => $this->detectCountry((string) $record->ip_address),
                ];
            })->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function decodePayload(string $payload): array
    {
        $decoded = base64_decode($payload, true);

        if ($decoded === false || $decoded === '') {
            return [];
        }

        $data = json_decode($decoded, true);

        return is_array($data) ? $data : [];
    }

    public function relativeTime(int $timestamp): string
    {
        if ($timestamp === 0) {
            return 'Unknown';
        }

        try {
            $date = Carbon::createFromTimestamp($timestamp);

            if ($date === null) {
                return 'Unknown';
            }

            return $date->diffForHumans();
        } catch (\Throwable) {
            return 'Unknown';
        }
    }

    public function detectBrowser(string $ua): string
    {
        if (str_contains($ua, 'Edg/') || str_contains($ua, 'Edge/')) {
            return 'Edge';
        }
        if (str_contains($ua, 'OPR/') || str_contains($ua, 'Opera')) {
            return 'Opera';
        }
        if (str_contains($ua, 'Brave')) {
            return 'Brave';
        }
        if (str_contains($ua, 'Vivaldi')) {
            return 'Vivaldi';
        }
        if (str_contains($ua, 'SamsungBrowser')) {
            return 'Samsung';
        }
        if (str_contains($ua, 'Firefox/')) {
            return 'Firefox';
        }
        if (str_contains($ua, 'Chrome/')) {
            return 'Chrome';
        }
        if (str_contains($ua, 'Safari/')) {
            return 'Safari';
        }
        if (str_contains($ua, 'curl/')) {
            return 'cURL';
        }
        if (str_contains($ua, 'Postman')) {
            return 'Postman';
        }

        return 'Unknown';
    }

    public function detectPlatform(string $ua): string
    {
        if (str_contains($ua, 'iPad') || str_contains($ua, 'iPhone') || str_contains($ua, 'iPod')) {
            return 'iOS';
        }
        if (str_contains($ua, 'Android')) {
            return 'Android';
        }
        if (str_contains($ua, 'CrOS')) {
            return 'ChromeOS';
        }
        if (str_contains($ua, 'Mac OS X') || str_contains($ua, 'macOS')) {
            return 'macOS';
        }
        if (str_contains($ua, 'Windows')) {
            return 'Windows';
        }
        if (str_contains($ua, 'Linux')) {
            return 'Linux';
        }

        return 'Unknown';
    }

    public function detectDevice(string $ua): string
    {
        if (str_contains($ua, 'iPad')) {
            return 'Tablet';
        }
        if (str_contains($ua, 'iPhone') || str_contains($ua, 'iPod')) {
            return 'Mobile';
        }
        if (str_contains($ua, 'Android')) {
            if (preg_match('/Android.*Mobile|Mobile.*Android/', $ua)) {
                return 'Mobile';
            }

            return 'Tablet';
        }
        if (str_contains($ua, 'Mobile') || str_contains($ua, 'mobi')) {
            return 'Mobile';
        }

        return 'Desktop';
    }

    public function detectCountry(string $ip): string
    {
        if ($ip === '127.0.0.1' || $ip === '::1') {
            return 'Local';
        }

        $private = [
            '10.' => true,
            '172.16.' => true,
            '172.17.' => true,
            '172.18.' => true,
            '172.19.' => true,
            '172.20.' => true,
            '172.21.' => true,
            '172.22.' => true,
            '172.23.' => true,
            '172.24.' => true,
            '172.25.' => true,
            '172.26.' => true,
            '172.27.' => true,
            '172.28.' => true,
            '172.29.' => true,
            '172.30.' => true,
            '172.31.' => true,
            '192.168.' => true,
        ];

        foreach ($private as $prefix => $_) {
            if (str_starts_with($ip, $prefix)) {
                return 'Private';
            }
        }

        return 'XX';
    }
}
