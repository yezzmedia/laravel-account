<?php

declare(strict_types=1);

namespace YezzMedia\Account\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Livewire\WithFileUploads;
use YezzMedia\Account\Support\AccountManager;
use YezzMedia\Account\Support\ProfileManager;

final class ProfilePage extends AccountPage
{
    use WithFileUploads;

    protected static ?string $slug = 'profile';

    protected string $view = 'account::pages.profile';

    protected static \UnitEnum|string|null $navigationGroup = 'General';

    protected static ?string $navigationLabel = 'Profile';

    protected static \BackedEnum|string|null $navigationIcon = 'user';

    protected static ?int $navigationSort = 2;

    public ?array $data = [];

    public $avatarUpload = null;

    public function mount(): void
    {
        $user = app(AccountManager::class)->currentUser();

        if ($user === null) {
            return;
        }

        $this->data = [
            'first_name' => data_get($user, 'first_name'),
            'last_name' => data_get($user, 'last_name'),
            'display_name' => data_get($user, 'display_name'),
            'job_title' => data_get($user, 'title'),
            'company' => data_get($user, 'company'),
            'phone' => data_get($user, 'phone'),
            'locale' => data_get($user, 'locale'),
            'timezone' => data_get($user, 'timezone'),
            'bio' => data_get($user, 'bio'),
            'address_line_1' => data_get($user, 'address_line_1'),
            'address_line_2' => data_get($user, 'address_line_2'),
            'postal_code' => data_get($user, 'postal_code'),
            'city' => data_get($user, 'city'),
            'state' => data_get($user, 'state'),
            'country_code' => data_get($user, 'country_code'),
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([
                    Section::make('Identity')
                        ->description('Your basic contact and profile information.')
                        ->columns(2)
                        ->schema([
                            TextInput::make('first_name')
                                ->nullable()
                                ->maxLength(255)
                                ->rule('string'),
                            TextInput::make('last_name')
                                ->nullable()
                                ->maxLength(255)
                                ->rule('string'),
                            TextInput::make('display_name')
                                ->nullable()
                                ->maxLength(255)
                                ->rule('string'),
                            TextInput::make('job_title')
                                ->label('Job title')
                                ->nullable()
                                ->maxLength(150)
                                ->rule('string'),
                            TextInput::make('company')
                                ->columnSpanFull()
                                ->nullable()
                                ->maxLength(150)
                                ->rule('string'),
                        ]),

                    Section::make('Details')
                        ->description('Additional information about you.')
                        ->columns(2)
                        ->schema([
                            Textarea::make('bio')
                                ->columnSpanFull()
                                ->nullable()
                                ->maxLength(1000)
                                ->rule('string'),
                            TextInput::make('phone')
                                ->tel()
                                ->nullable()
                                ->maxLength(50)
                                ->rule('string'),
                            Select::make('locale')
                                ->options(fn () => config('account.profile.locales', ['en' => 'English']))
                                ->nullable()
                                ->rule('string'),
                            Select::make('timezone')
                                ->options(fn () => collect(\DateTimeZone::listIdentifiers())
                                    ->mapWithKeys(fn (string $tz) => [$tz => $tz])
                                    ->all())
                                ->nullable()
                                ->searchable()
                                ->rule('string'),
                        ]),

                    Section::make('Address')
                        ->description('Your physical address.')
                        ->columns(2)
                        ->schema([
                            TextInput::make('address_line_1')
                                ->columnSpanFull()
                                ->nullable()
                                ->maxLength(255)
                                ->rule('string'),
                            TextInput::make('address_line_2')
                                ->columnSpanFull()
                                ->nullable()
                                ->maxLength(255)
                                ->rule('string'),
                            TextInput::make('postal_code')
                                ->nullable()
                                ->maxLength(20)
                                ->rule('string'),
                            TextInput::make('city')
                                ->nullable()
                                ->maxLength(120)
                                ->rule('string'),
                            TextInput::make('state')
                                ->label('State/Region')
                                ->nullable()
                                ->maxLength(120)
                                ->rule('string'),
                            Select::make('country_code')
                                ->label('Country')
                                ->options(fn () => config('account.profile.countries', ['DE' => 'Germany']))
                                ->nullable()
                                ->searchable()
                                ->rule('string'),
                        ]),
                ])
                    ->statePath('data')
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Actions::make([
                            Action::make('save')
                                ->label('Save profile')
                                ->submit('save')
                                ->keyBindings(['mod+s']),
                        ]),
                    ]),
            ]);
    }

    public function updateAvatar(): void
    {
        $this->validate([
            'avatarUpload' => ['image', 'max:2048'],
        ]);

        $user = app(AccountManager::class)->currentUser();

        if ($user === null) {
            return;
        }

        $manager = new ImageManager(new Driver);

        $image = $manager->read($this->avatarUpload->getRealPath())
            ->cover(400, 400)
            ->toJpeg(85);

        $filename = 'avatars/'.md5(uniqid((string) $user->getAuthIdentifier(), true)).'.jpg';
        Storage::disk('public')->put($filename, $image);
        $url = Storage::disk('public')->url($filename);

        app(ProfileManager::class)->update($user, ['avatar_url' => $url]);

        if ($user instanceof Model) {
            $user->refresh();
        }

        $this->avatarUpload = null;

        Notification::make()
            ->success()
            ->title('Photo updated')
            ->body('Your profile photo has been changed.')
            ->send();

        $this->js('setTimeout(() => window.location.reload(), 800)');
    }

    public function save(): void
    {
        $user = app(AccountManager::class)->currentUser();

        app(ProfileManager::class)->update($user, $this->data ?? []);

        if ($user instanceof Model) {
            $user->refresh();
        }

        Notification::make()
            ->success()
            ->title(__('account::profile.updated_title'))
            ->body(__('account::profile.updated_body'))
            ->send();

        $this->js('setTimeout(() => window.location.reload(), 800)');
    }

    protected function getPageTitle(): string
    {
        return $this->translate('account.pages.profile.title', 'Profile');
    }

    protected function getPageDescription(): string
    {
        return $this->translate('account.pages.profile.description', 'Update your personal information.');
    }

    protected function pageData(?Authenticatable $user = null): array
    {
        return app(ProfileManager::class)->pageData($user);
    }
}
