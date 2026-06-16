<?php

declare(strict_types=1);

namespace YezzMedia\Account\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use YezzMedia\Account\Support\AccountManager;
use YezzMedia\Account\Support\NotificationManager;
use YezzMedia\Account\Support\SecurityManager;

final class SecurityPage extends AccountPage
{
    protected static ?string $slug = 'security';

    protected string $view = 'account::pages.security';

    protected static \UnitEnum|string|null $navigationGroup = 'General';

    protected static ?string $navigationLabel = 'Security';

    protected static \BackedEnum|string|null $navigationIcon = 'lock';

    protected static ?int $navigationSort = 3;

    public ?array $data = [];

    public function mount(): void
    {
        $user = app(AccountManager::class)->currentUser();

        if ($user === null) {
            return;
        }

        $prefs = app(NotificationManager::class)->preferences($user)['security_alerts'] ?? [];
        $defaults = config('account.security.alerts', []);

        $this->data = [
            'current_password' => null,
            'new_password' => null,
            'new_password_confirmation' => null,
            'alert_new_device' => $prefs['new_device_login'] ?? ($defaults['new_device_login']['default'] ?? true),
            'alert_password_change' => $prefs['password_changed'] ?? ($defaults['password_changed']['default'] ?? true),
            'alert_settings_change' => $prefs['settings_changed'] ?? ($defaults['settings_changed']['default'] ?? true),
        ];
    }

    public function form(Schema $schema): Schema
    {
        $guard = config('account.panel.guard', 'web');

        return $schema
            ->components([
                Form::make([
                    Section::make('Password')
                        ->description('Change your account password.')
                        ->columns(1)
                        ->schema([
                            TextInput::make('current_password')
                                ->password()
                                ->label('Current password')
                                ->nullable()
                                ->currentPassword(guard: $guard)
                                ->requiredWith('new_password'),
                            TextInput::make('new_password')
                                ->password()
                                ->revealable()
                                ->label('New password')
                                ->nullable()
                                ->minLength(8)
                                ->requiredWith('current_password')
                                ->confirmed()
                                ->live()
                                ->helperText(function (Get $get): ?HtmlString {
                                    $value = $get('new_password') ?? '';
                                    if ($value === '') {
                                        return null;
                                    }

                                    $checks = [
                                        ['label' => 'At least 8 characters', 'pass' => strlen($value) >= 8],
                                        ['label' => 'Uppercase letter (A-Z)', 'pass' => (bool) preg_match('/[A-Z]/', $value)],
                                        ['label' => 'Lowercase letter (a-z)', 'pass' => (bool) preg_match('/[a-z]/', $value)],
                                        ['label' => 'Number (0-9)', 'pass' => (bool) preg_match('/[0-9]/', $value)],
                                        ['label' => 'Special character (!@#$)', 'pass' => (bool) preg_match('/[^a-zA-Z0-9]/', $value)],
                                    ];

                                    $html = '<div class="mt-1 space-y-0.5">';
                                    foreach ($checks as $check) {
                                        $color = $check['pass']
                                            ? 'text-emerald-600 dark:text-emerald-400'
                                            : 'text-gray-400 dark:text-gray-500';
                                        $icon = $check['pass'] ? '&#10003;' : '&#10007;';
                                        $html .= '<div class="flex items-center gap-1.5 text-xs '.$color.'">'.$icon.' '.e($check['label']).'</div>';
                                    }
                                    $html .= '</div>';

                                    return new HtmlString($html);
                                }),
                            TextInput::make('new_password_confirmation')
                                ->password()
                                ->label('Confirm new password')
                                ->nullable()
                                ->requiredWith('current_password'),
                        ]),

                    Section::make('Security notifications')
                        ->description('Stay informed about important security events.')
                        ->columns(1)
                        ->schema([
                            Checkbox::make('alert_new_device')
                                ->label('New device login'),
                            Checkbox::make('alert_password_change')
                                ->label('Password change'),
                            Checkbox::make('alert_settings_change')
                                ->label('Account settings change'),
                        ]),
                ])
                    ->statePath('data')
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Actions::make([
                            Action::make('save')
                                ->label('Save security settings')
                                ->submit('save')
                                ->keyBindings(['mod+s']),
                        ]),
                    ]),
            ]);
    }

    public function save(): void
    {
        $data = $this->data;
        $user = app(AccountManager::class)->currentUser();

        if (! empty($data['current_password'])) {
            app(SecurityManager::class)->updatePassword($user, $data['new_password']);
        }

        app(SecurityManager::class)->updateAlertPreferences($user, [
            'new_device_login' => (bool) ($data['alert_new_device'] ?? false),
            'password_changed' => (bool) ($data['alert_password_change'] ?? false),
            'settings_changed' => (bool) ($data['alert_settings_change'] ?? false),
        ]);

        if ($user instanceof Model) {
            $user->refresh();
        }

        Notification::make()
            ->success()
            ->title(__('account::security.updated_title'))
            ->body(__('account::security.updated_body'))
            ->send();
    }

    public function regenerate(): void
    {
        $user = app(AccountManager::class)->currentUser();
        app(SecurityManager::class)->regenerateRecoveryCodes($user);

        Notification::make()
            ->success()
            ->title(__('account::security.codes_generated'))
            ->send();
    }

    public function regenerateAction(): Action
    {
        return Action::make('regenerate')
            ->label('Regenerate recovery codes')
            ->icon('heroicon-m-arrow-path')
            ->requiresConfirmation()
            ->modalHeading('Regenerate recovery codes?')
            ->modalDescription('Old codes will stop working immediately.')
            ->action(function () {
                $user = app(AccountManager::class)->currentUser();
                app(SecurityManager::class)->regenerateRecoveryCodes($user);

                Notification::make()
                    ->success()
                    ->title('New recovery codes generated')
                    ->send();
            });
    }

    protected function getPageTitle(): string
    {
        return $this->translate('account.pages.security.title', 'Security');
    }

    protected function getPageDescription(): string
    {
        return $this->translate('account.pages.security.description', 'Password, two-factor, and security notifications.');
    }

    protected function pageData(?Authenticatable $user = null): array
    {
        return app(SecurityManager::class)->pageData($user);
    }
}
