<?php

namespace App\Providers\Filament;

use App\Filament\AdminNotificationInbox;
use App\Filament\Pages\Auth\Login;
use App\Filament\Resources\MyDevices\MyDevicesResource;
use App\Http\Middleware\EnsureAdminSessionIsActive;
use App\Notifications\AdminLoginOtpNotification;
use Filament\Actions\Action;
use Filament\Auth\MultiFactor\Email\EmailAuthentication;
use Filament\Enums\DatabaseNotificationsPosition;
use Filament\Enums\ThemeMode;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Contracts\View\View;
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
            ->defaultThemeMode(ThemeMode::System)
            ->darkMode(true)
            ->userMenu()
            ->userMenuItems([
                'account-email' => Action::make('account-email')
                    ->label(fn (): string => filament()->auth()->user()?->email ?? '')
                    ->icon('heroicon-o-envelope')
                    ->disabled()
                    ->color('primary'),
                'my-devices' => Action::make('my-devices')
                    ->label('Manage my devices')
                    ->icon('heroicon-o-computer-desktop')
                    ->url(fn (): string => MyDevicesResource::getUrl()),
            ])
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(Login::class)
            ->multiFactorAuthentication([
                EmailAuthentication::make()->codeNotification(AdminLoginOtpNotification::class),
            ], isRequired: true)
            ->brandName('VELTRIX')
            ->databaseNotifications(
                livewireComponent: AdminNotificationInbox::class,
                position: DatabaseNotificationsPosition::Topbar,
            )
            ->navigationGroups([
                NavigationGroup::make('Daily Operations'),
                NavigationGroup::make('Products & Unit'),
                NavigationGroup::make('Inventory & Fulfillment'),
                NavigationGroup::make('Marketing & Storefront'),
                NavigationGroup::make('System & Integrations'),
                NavigationGroup::make('Access Control'),
            ])

            // ? This is for showing in the email and theme toggole in top
            // ->renderHook(
            //     PanelsRenderHook::TOPBAR_START,
            //     fn (): View => view(
            //         'filament.admin.partials.navbar-user-email'
            //     ),
            // )
            // ->renderHook(
            //     PanelsRenderHook::TOPBAR_START,
            //     fn (): View => view(
            //         'filament.admin.partials.theme-toggle'
            //     ),
            // )
            ->globalSearch(false)
            ->renderHook(
                PanelsRenderHook::TOPBAR_START,
                fn (): View => view('filament.admin.partials.navigation-search', ['placement' => 'topbar']),
            )
            ->renderHook(
                PanelsRenderHook::SIDEBAR_NAV_START,
                fn (): View => view('filament.admin.partials.navigation-search', ['placement' => 'sidebar']),
            )
            ->renderHook(
                PanelsRenderHook::SIDEBAR_NAV_START,
                fn (): View => view('filament.admin.partials.home-button'),
            )
            ->brandLogo(fn () => view('filament.admin.brand-logo'))
            ->favicon(asset('logo/veltrix-icon.svg'))
            ->colors([
                'primary' => Color::Amber,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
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
            ])
            ->authMiddleware([
                Authenticate::class,
                EnsureAdminSessionIsActive::class,
            ]);
    }
}
