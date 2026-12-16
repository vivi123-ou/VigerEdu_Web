<?php

namespace App\Http\Middleware;

use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;

/**
 * Thay cho middleware "bắt buộc 2FA" mặc định của Filament (áp cho mọi người):
 * chỉ TÀI KHOẢN CHÍNH bắt buộc bật xác thực hai lớp; chưa bật => chuyển tới trang thiết lập.
 * Nhân sự không bắt buộc (vẫn tự bật được ở trang Hồ sơ).
 */
class RequireOwnerTwoFactor
{
    public function handle(Request $request, Closure $next): mixed
    {
        $user = Filament::auth()->user();

        if (! $user?->isOwner() || $user->hasTwoFactorEnabled()) {
            return $next($request);
        }

        return redirect()->guest(Filament::getSetUpRequiredMultiFactorAuthenticationUrl());
    }
}
