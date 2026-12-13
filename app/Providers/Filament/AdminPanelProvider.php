<?php

namespace App\Providers\Filament;

use App\Filament\AvatarProviders\InitialsAvatarProvider;
use App\Http\Middleware\RequirePasskey;
use App\Http\Middleware\SetLocale;
use App\Modules\ModuleRegistry;
use App\Support\AdminArea;
use App\Support\Brand;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path(AdminArea::path())
            // No Filament login (it would use passwords): guests go to the app's /login.
            // Admins additionally need a passkey (RequirePasskey).
            ->colors([
                'primary' => Color::hex(Brand::THEME_COLOR),
            ])
            ->favicon(Brand::asset('favicon.svg'))
            // Initials as inline SVG: no request to ui-avatars.com (CSP, privacy).
            ->defaultAvatarProvider(InitialsAvatarProvider::class)
            ->navigationItems([
                // Right below the dashboard (sort -2): back to the family app.
                NavigationItem::make('back-to-app')
                    ->label(fn (): string => __('Back to the app'))
                    ->url(fn (): string => route('home'))
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->sort(-1),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            // Modules bring their own resources through the registry.
            ->resources(app(ModuleRegistry::class)->filamentResources())
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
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
                // Filament routes do not run the web group: same rate limit as the app.
                'throttle:global',
            ])
            // The admin area speaks the admin's language, like the app. Persistent,
            // so Livewire requests (saving a form) keep it too.
            ->middleware([SetLocale::class], isPersistent: true)
            ->authMiddleware([
                Authenticate::class,
                RequirePasskey::class,
            ]);
    }
}
