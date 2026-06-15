<?php

declare(strict_types=1);

namespace YezzMedia\Account\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Auth\Authenticatable;
use YezzMedia\Account\Support\AccountManager;
use YezzMedia\Account\Support\DeviceManager;

final class DevicesPage extends AccountPage
{
    protected static ?string $slug = 'devices';

    protected string $view = 'account::pages.devices';

    protected static \UnitEnum|string|null $navigationGroup = 'General';

    protected static ?string $navigationLabel = 'Devices';

    protected static \BackedEnum|string|null $navigationIcon = 'monitor';

    protected static ?int $navigationSort = 4;

    public ?array $data = [];

    public function mount(): void
    {
        $this->data = [
            'password' => null,
        ];
    }

    public function form(Schema $schema): Schema
    {
        $guard = config('account.panel.guard', 'web');

        return $schema
            ->components([
                Form::make([
                    Section::make('Log out other devices')
                        ->description('Terminate all other active sessions.')
                        ->columns(1)
                        ->schema([
                            TextInput::make('password')
                                ->password()
                                ->label('Your password')
                                ->required()
                                ->currentPassword(guard: $guard)
                                ->helperText('Enter your password to log out all other browsers and devices.'),
                        ]),
                ])
                    ->statePath('data')
                    ->livewireSubmitHandler('logoutOtherDevices')
                    ->footer([
                        Actions::make([
                            Action::make('logoutOtherDevices')
                                ->label('Log out other devices')
                                ->submit('logoutOtherDevices')
                                ->icon('heroicon-m-arrow-right-on-rectangle'),
                        ]),
                    ]),
            ]);
    }

    public function logoutOtherDevices(): void
    {
        $data = $this->form->getState();
        $user = app(AccountManager::class)->currentUser();

        app(DeviceManager::class)->logoutOtherDevices($user);

        $this->data['password'] = null;

        Notification::make()
            ->success()
            ->title('Other devices logged out')
            ->body('All other active sessions have been terminated.')
            ->send();
    }

    public function terminateSession(string $sessionId): void
    {
        $user = app(AccountManager::class)->currentUser();
        app(DeviceManager::class)->terminateSession($user, $sessionId);

        Notification::make()
            ->success()
            ->title('Session terminated')
            ->body('The selected session has been signed out.')
            ->send();
    }

    protected function getPageTitle(): string
    {
        return $this->translate('account.pages.devices.title', 'Devices & Sessions');
    }

    protected function getPageDescription(): string
    {
        return $this->translate('account.pages.devices.description', 'Manage your active sessions and signed-in devices.');
    }

    protected function pageData(?Authenticatable $user = null): array
    {
        return app(DeviceManager::class)->pageData($user);
    }
}
