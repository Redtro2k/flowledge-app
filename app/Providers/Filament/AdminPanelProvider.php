<?php

namespace App\Providers\Filament;

use App\Filament\Auth\Login;
use App\Filament\Auth\Register;
use App\Filament\Pages\Dashboard;
use App\Filament\Resources\AccountHolders\AccountHolderResource;
use App\Livewire\Filament\EditProfileForm;
use App\Models\Account\Holder;
use Filament\Actions\Action;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Hammadzafar05\MobileBottomNav\MobileBottomNav;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Joaopaulolndev\FilamentEditProfile\FilamentEditProfilePlugin;
use Joaopaulolndev\FilamentEditProfile\Pages\EditProfilePage;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->registration(Register::class)
            ->login(Login::class)
            ->colors([
                'primary' => Color::Amber,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->navigationGroups([
                NavigationGroup::make()->label('Overview'),
                NavigationGroup::make()->label('Money Management'),
                NavigationGroup::make()->label('Services'),
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->plugins([
                FilamentEditProfilePlugin::make()
                    ->setIcon('heroicon-o-user')
                    ->shouldRegisterNavigation(false)
                    ->shouldShowEditProfileForm(false)
                    ->shouldShowEmailForm()
                    ->shouldShowSanctumTokens()
                    ->shouldShowAvatarForm()
                    ->customProfileComponents([
                        EditProfileForm::class,
                    ])
                    ->shouldShowBrowserSessionsForm(),
                MobileBottomNav::make(),
            ])
            ->userMenuItems([
                Action::make('profile')
                    ->label(fn () => auth()->user()->name)
                    ->url(fn () => EditProfilePage::getUrl())
                    ->icon('heroicon-o-user'),
                Action::make('wallet')
                    ->label('My Wallet')
                    ->badge(fn () => Holder::where('user_id', Auth::id())->count())
                    ->badgeColor('primary')
                    ->url(fn () => AccountHolderResource::getUrl('index'))
                    ->icon('heroicon-o-wallet'),
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
