<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Đăng nhập dùng trang của Filament (/admin/login: có 2FA, giới hạn số lần thử).
 * /login chỉ chuyển hướng sang đó (routes/web.php). Controller này chỉ còn đăng xuất
 * cho các trang quản trị cũ (/admin/posts) gửi form POST /logout.
 */
class LoginController extends Controller
{
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/admin/login');
    }
}
