<?php

declare(strict_types=1);

namespace YezzMedia\Account\Notifications;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use YezzMedia\Account\Support\DeviceManager;
use YezzMedia\Account\Support\NotificationManager;

final class NewDeviceLoginNotification extends Notification
{
    public function __construct(
        public string $ip,
        public string $userAgent,
    ) {}

    public function via(Authenticatable $notifiable): array
    {
        $channels = ['database'];

        try {
            $prefs = app(NotificationManager::class)->preferences($notifiable);

            if ($prefs['security_alerts']['email'] ?? false) {
                $channels[] = 'mail';
            }
        } catch (\Throwable) {
            // email is optional
        }

        return $channels;
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(Authenticatable $notifiable): array
    {
        $device = app(DeviceManager::class);
        $ua = $this->userAgent;

        return [
            'title' => 'New device login',
            'ip' => $this->ip,
            'user_agent' => $this->userAgent,
            'browser' => $device->detectBrowser($ua),
            'platform' => $device->detectPlatform($ua),
            'device' => $device->detectDevice($ua),
            'country' => $device->detectCountry($this->ip),
            'time' => now()->toIso8601String(),
        ];
    }

    public function toMail(Authenticatable $notifiable): MailMessage
    {
        $device = app(DeviceManager::class);
        $ua = $this->userAgent;

        return (new MailMessage)
            ->subject('New device login to your account')
            ->line('A new device was used to sign in to your account.')
            ->line('Browser: '.$device->detectBrowser($ua))
            ->line('Platform: '.$device->detectPlatform($ua))
            ->line('Device: '.$device->detectDevice($ua))
            ->line('IP address: '.$this->ip)
            ->line('If this was not you, please change your password immediately.')
            ->action('Review activity', url('/'.trim(config('account.panel.path', 'account'), '/').'/activity-page'));
    }
}
