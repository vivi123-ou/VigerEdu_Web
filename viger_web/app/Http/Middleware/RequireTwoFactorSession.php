<?php

namespace App\Http\Middleware;

use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;

/**
 * Tài khoản đã bật xác thực hai lớp chỉ được vào /admin bằng phiên đã đăng nhập qua /admin/login
 * (nơi hỏi mã 2FA). Phiên đến từ trang đăng nhập khác dùng chung (vd. /login của CRM) => đăng xuất,
 * yêu cầu đăng nhập lại ở /admin/login.
 */
class RequireTwoFactorSession
{
    public const SESSION_KEY = 'admin_login_verified_user';

    public function handle(Request $request, Closure $next): mixed
    {
        $user = Filament::auth()->user();

        if (! $user?->hasTwoFactorEnabled() || $request->session()->get(self::SESSION_KEY) === $user->getAuthIdentifier()) {
            return $next($request);
        }

        Filament::auth()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->to(Filament::getLoginUrl())
            ->with('status', 'Tài khoản này đã bật xác thực hai lớp. Vui lòng đăng nhập tại đây và nhập mã.');
    }
}
