<?php

namespace App\Providers\Filament;

use App\Filament\Pages\EditProfile;
use App\Filament\Pages\ToDo;
use App\Filament\Support\InitialsAvatar;
use App\Http\Middleware\PrivateAdminPage;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/** The staff area at /admin. Public pages share none of its session or cookies. */
class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName('Dark Knight Auto Studio')
            // The staff area is light only, and the logo's soft black shadow and small print need a dark
            // backdrop, so the version on its own dark plate is used in both modes.
            ->brandLogo(fn (): string => asset('images/brand/logo-plate-440.webp'))
            ->darkModeBrandLogo(fn (): string => asset('images/brand/logo-plate-440.webp'))
            ->brandLogoHeight('3.5rem')
            ->favicon(fn (): string => asset('favicon-32.png'))
            ->login()
            ->profile(EditProfile::class, isSimple: false)
            // Every account must set up an authenticator app before it can do anything.
            ->multiFactorAuthentication(AppAuthentication::make()->recoverable()->brandName('Dark Knight Auto Studio'), isRequired: true)
            // Darker shades than the defaults, so text on them stays readable.
            ->colors(['primary' => Color::hex('#bc5234'), 'gray' => Color::Slate])
            ->defaultAvatarProvider(InitialsAvatar::class)
            ->pages([ToDo::class])
            ->unsavedChangesAlerts()
            // One colour scheme to keep readable and to test.
            ->darkMode(false)
            // Repairs to faults in Filament's own markup: see the view.
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): string => view('filament.accessibility')->render())
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): string => view('partials.icons', ['skipMain' => true])->render())
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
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
                PrivateAdminPage::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
