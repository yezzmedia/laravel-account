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
use YezzMedia\Account\Support\DataExportManager;
use YezzMedia\Account\Support\PrivacyManager;

final class PrivacyPage extends AccountPage
{
    protected static ?string $slug = 'privacy';

    protected string $view = 'account::pages.privacy';

    protected static \UnitEnum|string|null $navigationGroup = 'Account';

    protected static ?string $navigationLabel = 'Privacy';

    protected static \BackedEnum|string|null $navigationIcon = 'eye';

    protected static ?int $navigationSort = 1;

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
                    Section::make('Delete account')
                        ->description('Permanently remove your account and all associated data.')
                        ->columns(1)
                        ->schema([
                            TextInput::make('password')
                                ->password()
                                ->label('Confirm your password')
                                ->required()
                                ->currentPassword(guard: $guard)
                                ->helperText('Enter your password to confirm account deletion. This action is irreversible.'),
                        ]),
                ])
                    ->statePath('data')
                    ->livewireSubmitHandler('requestDeletion')
                    ->footer([
                        Actions::make([
                            Action::make('requestDeletion')
                                ->label('Delete my account')
                                ->color('danger')
                                ->submit('requestDeletion')
                                ->icon('heroicon-m-trash'),
                        ]),
                    ]),
            ]);
    }

    public function requestExport(): void
    {
        $user = app(AccountManager::class)->currentUser();
        $result = app(PrivacyManager::class)->requestDataExport($user);

        if ($result !== null && ($result['status'] ?? '') === 'completed') {
            Notification::make()
                ->success()
                ->title(__('account::privacy.export_ready_title'))
                ->body(__('account::privacy.export_ready_body'))
                ->send();
        } else {
            Notification::make()
                ->success()
                ->title(__('account::privacy.export_started_title'))
                ->body(__('account::privacy.export_started_body'))
                ->send();
        }
    }

    public function requestDeletion(): void
    {
        $user = app(AccountManager::class)->currentUser();
        app(PrivacyManager::class)->requestAccountDeletion($user);

        Notification::make()
            ->warning()
            ->title(__('account::privacy.deletion_requested_title'))
            ->body(__('account::privacy.deletion_requested_body'))
            ->send();
    }

    public function requestExportAction(): Action
    {
        return Action::make('requestExport')
            ->label('Request data export')
            ->icon('heroicon-m-arrow-down-tray')
            ->color('primary')
            ->requiresConfirmation()
            ->modalHeading('Request data export?')
            ->modalDescription('Your data will be collected and a ZIP file will be generated for download.')
            ->action(function () {
                $user = app(AccountManager::class)->currentUser();
                $result = app(PrivacyManager::class)->requestDataExport($user);

                if ($result !== null && ($result['status'] ?? '') === 'completed') {
                    Notification::make()
                        ->success()
                        ->title('Export ready')
                        ->body('Your data export has been generated and is available for download below.')
                        ->send();
                } else {
                    Notification::make()
                        ->success()
                        ->title('Export started')
                        ->body('Your data export is being prepared. Check back shortly.')
                        ->send();
                }
            });
    }

    public function downloadExport(int $exportId): mixed
    {
        $user = app(AccountManager::class)->currentUser();
        $path = app(DataExportManager::class)->download($user, $exportId);

        if ($path === null) {
            Notification::make()
                ->danger()
                ->title('Export not found')
                ->body('This export is no longer available.')
                ->send();

            return null;
        }

        return response()->download($path);
    }

    protected function getPageTitle(): string
    {
        return $this->translate('account.pages.privacy.title', 'Privacy');
    }

    protected function getPageDescription(): string
    {
        return $this->translate('account.pages.privacy.description', 'Control your data and account lifecycle.');
    }

    protected function pageData(?Authenticatable $user = null): array
    {
        return app(PrivacyManager::class)->pageData($user);
    }
}
