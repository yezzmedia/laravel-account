<?php

declare(strict_types=1);

namespace YezzMedia\Account\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Auth\Authenticatable;
use YezzMedia\Account\Support\AccountManager;
use YezzMedia\Account\Support\NotificationManager;

final class NotificationsPage extends AccountPage
{
    protected static ?string $slug = 'notifications';

    protected string $view = 'account::pages.notifications';

    protected static \UnitEnum|string|null $navigationGroup = 'Account';

    protected static ?string $navigationLabel = 'Notifications';

    protected static \BackedEnum|string|null $navigationIcon = 'bell';

    protected static ?int $navigationSort = 2;

    public ?array $data = [];

    public function mount(): void
    {
        $prefs = app(NotificationManager::class)->preferences(
            app(AccountManager::class)->currentUser(),
        );

        $this->data = [];

        foreach ($prefs as $category => $channels) {
            foreach ($channels as $channel => $enabled) {
                $this->data[$category.'_'.$channel] = $enabled;
            }
        }
    }

    public function form(Schema $schema): Schema
    {
        $categories = [
            'security_alerts' => ['label' => 'Security alerts', 'description' => 'Stay informed about security-relevant events.', 'icon' => 'shield'],
            'account_updates' => ['label' => 'Account updates', 'description' => 'Updates about changes to your account.', 'icon' => 'user'],
            'marketing' => ['label' => 'Marketing', 'description' => 'Promotional emails and offers.', 'icon' => 'mail'],
            'product_news' => ['label' => 'Product news', 'description' => 'New features and product announcements.', 'icon' => 'info'],
        ];

        $channelLabels = [
            'email' => 'Email',
            'in_app' => 'In-App',
        ];

        $sections = [];

        foreach ($categories as $catKey => $catInfo) {
            $fields = [];

            foreach ($channelLabels as $chKey => $chLabel) {
                $fields[] = Checkbox::make($catKey.'_'.$chKey)
                    ->label($chLabel);
            }

            $sections[] = Section::make($catInfo['label'])
                ->description($catInfo['description'])
                ->columns(2)
                ->schema($fields);
        }

        return $schema
            ->components([
                Form::make($sections)
                    ->statePath('data')
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Actions::make([
                            Action::make('save')
                                ->label('Save notification preferences')
                                ->submit('save')
                                ->keyBindings(['mod+s']),
                        ]),
                    ]),
            ]);
    }

    public function save(): void
    {
        $user = app(AccountManager::class)->currentUser();
        app(NotificationManager::class)->updatePreferences($user, $this->data ?? []);

        Notification::make()
            ->success()
            ->title('Preferences saved')
            ->body('Your notification preferences have been updated.')
            ->send();
    }

    public function markAsRead(string $notificationId): void
    {
        $user = app(AccountManager::class)->currentUser();
        app(NotificationManager::class)->markAsRead($user, $notificationId);
    }

    public function markAllAsRead(): void
    {
        $user = app(AccountManager::class)->currentUser();
        app(NotificationManager::class)->markAllAsRead($user);
    }

    protected function getPageTitle(): string
    {
        return $this->translate('account.pages.notifications.title', 'Notifications');
    }

    protected function getPageDescription(): string
    {
        return $this->translate('account.pages.notifications.description', 'Control how and when you are notified.');
    }

    protected function pageData(?Authenticatable $user = null): array
    {
        return app(NotificationManager::class)->pageData($user);
    }
}
