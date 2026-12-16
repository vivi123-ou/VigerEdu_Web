<?php

namespace App\Observers;

use App\Models\AccountLog;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Ghi nhật ký mọi thay đổi tài khoản (dù sửa từ trang admin, trang quên mật khẩu hay dòng lệnh)
 * và vô hiệu "ghi nhớ đăng nhập" khi đổi mật khẩu hoặc khoá tài khoản.
 * Phiên đang mở ở /admin tự bị đăng xuất khi mật khẩu đổi (Filament AuthenticateSession)
 * hoặc khi bị khoá (User::canAccessPanel kiểm tra active ở mỗi request).
 */
class UserAccountObserver
{
    /** Lệnh admin:reset-2fa bật cờ này vì tự ghi nhật ký riêng (two_factor_reset). */
    public static bool $quietTwoFactor = false;

    /** Trường được ghi tên vào nhật ký khi sửa (không ghi giá trị mật khẩu). */
    private const TRACKED = ['full_name', 'name', 'username', 'email', 'phone', 'role', 'crm_role', 'is_owner', 'crm_team_id'];

    public function updating(User $user): void
    {
        $locking = $user->isDirty('active') && ! $user->active;

        if (($user->isDirty('password') || $locking) && ! $user->isDirty('remember_token')) {
            $user->remember_token = Str::random(60);
        }
    }

    public function created(User $user): void
    {
        AccountLog::record('created', $user, ['role' => $user->role, 'is_owner' => (bool) $user->is_owner]);
    }

    public function updated(User $user): void
    {
        if ($user->wasChanged('password')) {
            $selfReset = auth()->guest() && ! app()->runningInConsole();
            AccountLog::record($selfReset ? 'password_reset_self' : 'password_changed', $user, actor: $selfReset ? $user : null);
        }

        if ($user->wasChanged('app_authentication_secret') && ! self::$quietTwoFactor) {
            AccountLog::record(filled($user->app_authentication_secret) ? 'two_factor_enabled' : 'two_factor_disabled', $user);
        }

        if ($user->wasChanged('active')) {
            AccountLog::record($user->active ? 'unlocked' : 'locked', $user);
        }

        $changed = array_values(array_intersect(self::TRACKED, array_keys($user->getChanges())));

        if ($changed) {
            AccountLog::record('updated', $user, ['fields' => $changed]);
        }
    }

    public function deleted(User $user): void
    {
        AccountLog::record('deleted', null, ['user_id' => $user->id, 'username' => $user->username], targetName: $user->displayName());
    }
}
