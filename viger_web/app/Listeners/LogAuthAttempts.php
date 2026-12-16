<?php

namespace App\Listeners;

use App\Models\AccountLog;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;

/** Ghi nhật ký đăng nhập / đăng xuất của tài khoản quản trị (role ADMIN). */
class LogAuthAttempts
{
    public function handleLogin(Login $event): void
    {
        if ($event->user instanceof User && $event->user->isAdmin()) {
            AccountLog::record('login', $event->user, actor: $event->user);
        }
    }

    public function handleLogout(Logout $event): void
    {
        if ($event->user instanceof User && $event->user->isAdmin()) {
            AccountLog::record('logout', $event->user, actor: $event->user);
        }
    }

    public function handleFailed(Failed $event): void
    {
        $username = (string) ($event->credentials['username'] ?? $event->credentials['email'] ?? '');
        $user = $event->user instanceof User ? $event->user : null;

        // Chỉ ghi tên đăng nhập đã gõ, không bao giờ ghi mật khẩu
        AccountLog::record('login_failed', $user, ['username' => mb_substr($username, 0, 100)], targetName: $user?->displayName() ?? $username);
    }
}
