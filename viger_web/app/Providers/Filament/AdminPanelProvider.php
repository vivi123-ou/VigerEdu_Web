<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\EditProfile;
use App\Filament\Pages\Auth\Login;
use App\Http\Middleware\RequireOwnerTwoFactor;
use App\Http\Middleware\RequireTwoFactorSession;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\View\PanelsRenderHook;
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
            ->path('admin')
            ->login(Login::class)
            ->profile(EditProfile::class, isSimple: false)
            // Xác thực hai lớp bằng ứng dụng (Google Authenticator, Microsoft Authenticator...) + mã khôi phục.
            // Bắt buộc chỉ với tài khoản chính: middleware riêng thay cho middleware mặc định (áp cho tất cả).
            ->multiFactorAuthentication([
                AppAuthentication::make()->recoverable()->brandName('VIGER EDU Admin'),
            ], isRequired: true)
            ->multiFactorAuthenticationRequiredMiddlewareName(RequireOwnerTwoFactor::class)
            ->brandName('VIGER EDU Admin')
            ->colors([
                'primary' => '#c1121f',
            ])
            ->sidebarCollapsibleOnDesktop()
            ->navigationGroups([
                'Nội dung Website',
                'Cấu hình hệ thống',
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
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
                RequireTwoFactorSession::class,
            ], isPersistent: true)
            // Link quên mật khẩu (tài khoản chính) + thông báo sau khi đặt lại mật khẩu
            ->renderHook(
                PanelsRenderHook::AUTH_LOGIN_FORM_AFTER,
                fn (): string => view('filament.auth.forgot-password-link')->render(),
            )
            // CKEditor 5 cho field App\Filament\Forms\Components\CKEditor
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => '<script src="https://cdn.ckeditor.com/ckeditor5/41.4.2/classic/ckeditor.js"></script>'
                    .'<script src="'.asset('js/filament-ckeditor.js').'?v='.filemtime(public_path('js/filament-ckeditor.js')).'"></script>'
                    .'<link rel="stylesheet" href="'.asset('css/filament-ckeditor.css').'?v='.filemtime(public_path('css/filament-ckeditor.css')).'">',
            );
    }
}
