<?php

namespace App\Livewire\Filament;

use Filament\Auth\Notifications\NoticeOfEmailChangeRequest;
use Filament\Auth\Notifications\VerifyEmailChange;
use Filament\Facades\Filament;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Exceptions\Halt;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Notification;
use Joaopaulolndev\FilamentEditProfile\Concerns\HasUser;
use Joaopaulolndev\FilamentEditProfile\Livewire\BaseProfileForm;
use League\Uri\Components\Query;

class EditProfileForm extends BaseProfileForm
{
    use HasUser;

    protected string $view = 'filament-edit-profile::livewire.edit-profile-form';

    public ?array $data = [];

    public $userClass;

    protected static int $sort = 10;

    public function mount(): void
    {
        $this->user = $this->getUser();

        $this->userClass = get_class($this->user);

        $fields = [
            config('filament-edit-profile.name_column', 'name'),
            'username',
            'email',
        ];

        if (filament('filament-edit-profile')->getShouldShowAvatarForm()) {
            $fields[] = config('filament-edit-profile.avatar_column', 'avatar_url');
        }

        if (filament('filament-edit-profile')->getShouldShowLocaleForm()) {
            $fields[] = config('filament-edit-profile.locale_column', 'locale');
        }

        if (filament('filament-edit-profile')->getShouldShowThemeColorForm()) {
            $fields[] = config('filament-edit-profile.theme_color_column', 'theme_color');
        }

        $this->form->fill($this->user->only($fields));
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('filament-edit-profile::default.profile_information'))
                    ->aside()
                    ->description(__('filament-edit-profile::default.profile_information_description'))
                    ->schema([
                        FileUpload::make(config('filament-edit-profile.avatar_column', 'avatar_url'))
                            ->label(__('filament-edit-profile::default.avatar'))
                            ->avatar()
                            ->imageEditor()
                            ->disk(config('filament-edit-profile.disk', 'public'))
                            ->visibility(config('filament-edit-profile.visibility', 'public'))
                            ->directory(filament('filament-edit-profile')->getAvatarDirectory())
                            ->rules(filament('filament-edit-profile')->getAvatarRules())
                            ->hidden(! filament('filament-edit-profile')->getShouldShowAvatarForm()),
                        TextInput::make(config('filament-edit-profile.name_column', 'name'))
                            ->label(__('filament-edit-profile::default.name'))
                            ->required(),
                        TextInput::make('username')
                            ->label('Username')
                            ->required()
                            ->minLength(3)
                            ->maxLength(255)
                            ->rule('regex:/^[A-Za-z0-9._-]+$/')
                            ->rule('not_regex:/@/')
                            ->autocomplete('username')
                            ->unique($this->userClass, 'username', ignorable: $this->user)
                            ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? mb_strtolower(trim($state)) : $state),
                        TextInput::make('email')
                            ->label(__('filament-edit-profile::default.email'))
                            ->email()
                            ->required()
                            ->hidden(! filament('filament-edit-profile')->getShouldShowEmailForm())
                            ->unique($this->userClass, ignorable: $this->user),
                        Select::make('locale')
                            ->label(__('filament-edit-profile::default.locale'))
                            ->options(filament('filament-edit-profile')->getOptionsLocaleForm())
                            ->rules(filament('filament-edit-profile')->getLocaleRules())
                            ->hidden(! filament('filament-edit-profile')->getShouldShowLocaleForm()),
                        ColorPicker::make('theme_color')
                            ->label(__('filament-edit-profile::default.theme_color'))
                            ->rules(filament('filament-edit-profile')->getThemeColorRules())
                            ->hidden(! filament('filament-edit-profile')->getShouldShowThemeColorForm()),
                    ]),
            ])
            ->statePath('data');
    }

    public function updateProfile(): void
    {
        $locale = null;
        $themeColor = null;

        if (filament('filament-edit-profile')->getShouldShowLocaleForm()) {
            $locale = $this->user->getAttributeValue('locale');
        }

        if (filament('filament-edit-profile')->getShouldShowThemeColorForm()) {
            $themeColor = $this->user->getAttributeValue('theme_color');
        }

        try {
            $data = $this->form->getState();

            if (Filament::hasEmailChangeVerification() && array_key_exists('email', $data)) {
                $this->sendEmailChangeVerification($this->user, $data['email']);

                unset($data['email']);
                $this->user->refresh();
            }

            $this->user->update($data);

            $this->dispatch('refresh-topbar');
        } catch (Halt $exception) {
            return;
        }

        FilamentNotification::make()
            ->success()
            ->title(__('filament-edit-profile::default.saved_successfully'))
            ->send();

        if (filament('filament-edit-profile')->getShouldShowLocaleForm() && $locale !== $this->user->getAttributeValue('locale')) {
            redirect(request()->header('referer'));

            return;
        }

        if (filament('filament-edit-profile')->getShouldShowThemeColorForm() && $themeColor !== $this->user->getAttributeValue('theme_color')) {
            redirect(request()->header('referer'));
        }
    }

    private function sendEmailChangeVerification(Authenticatable&Model $user, string $newEmail): void
    {
        if ($user->getAttributeValue('email') === $newEmail) {
            return;
        }

        $notification = app(VerifyEmailChange::class);
        $notification->url = Filament::getVerifyEmailChangeUrl($user, $newEmail);

        $verificationSignature = Query::new($notification->url)->get('signature');

        cache()->put($verificationSignature, true, ttl: now()->addHour());

        $user->notify(app(NoticeOfEmailChangeRequest::class, [
            'blockVerificationUrl' => Filament::getBlockEmailChangeVerificationUrl($user, $newEmail, $verificationSignature),
            'newEmail' => $newEmail,
        ]));

        Notification::route('mail', $newEmail)
            ->notify($notification);

        $this->getEmailChangeVerificationSentNotification($newEmail)?->send();

        $this->data['email'] = $user->getAttributeValue('email');
    }

    private function getEmailChangeVerificationSentNotification(string $newEmail): ?FilamentNotification
    {
        return FilamentNotification::make()
            ->success()
            ->title(__('filament-panels::auth/pages/edit-profile.notifications.email_change_verification_sent.title', ['email' => $newEmail]))
            ->body(__('filament-panels::auth/pages/edit-profile.notifications.email_change_verification_sent.body', ['email' => $newEmail]));
    }
}
