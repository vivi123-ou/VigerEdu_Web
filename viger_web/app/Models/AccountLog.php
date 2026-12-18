<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Nhật ký thao tác trên tài khoản quản trị. Chỉ ghi thêm, không sửa / xoá từ giao diện.
 * Ghi tự động: App\Observers\UserAccountObserver (tạo, sửa, khoá, đổi mật khẩu, xoá)
 * và App\Listeners\LogAuthAttempts (đăng nhập thành công / thất bại, đăng xuất).
 */
class AccountLog extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];

    protected $casts = [
        'details' => 'array',
        'created_at' => 'datetime',
    ];

    public const ACTIONS = [
        'created' => 'Tạo tài khoản',
        'updated' => 'Sửa thông tin',
        'password_changed' => 'Đổi / đặt lại mật khẩu',
        'password_reset_self' => 'Tự khôi phục mật khẩu (email/SMS)',
        'locked' => 'Khoá tài khoản',
        'unlocked' => 'Mở khoá tài khoản',
        'deleted' => 'Xoá tài khoản',
        'login' => 'Đăng nhập',
        'login_failed' => 'Đăng nhập thất bại',
        'logout' => 'Đăng xuất',
        'two_factor_enabled' => 'Bật xác thực hai lớp',
        'two_factor_disabled' => 'Tắt xác thực hai lớp',
        'two_factor_reset' => 'Gỡ xác thực hai lớp (khẩn cấp)',
        'ga_connected' => 'Kết nối Google Analytics',
        'ga_disconnected' => 'Ngắt kết nối Google Analytics',
    ];

    /** Ghi một dòng nhật ký; người thực hiện mặc định = người đang đăng nhập. */
    public static function record(string $action, ?User $target = null, array $details = [], ?User $actor = null, ?string $targetName = null): void
    {
        $actor ??= auth()->user();
        $request = app()->runningInConsole() ? null : request();

        try {
            static::create([
                'actor_id' => $actor?->id,
                'actor_name' => $actor?->displayName() ?? (app()->runningInConsole() ? 'Dòng lệnh' : null),
                'target_id' => $target?->id,
                'target_name' => $targetName ?? $target?->displayName(),
                'action' => $action,
                'details' => $details ?: null,
                'ip' => $request?->ip(),
                'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 255) : null,
            ]);
        } catch (\Throwable $e) {
            // Nhật ký lỗi (vd. chưa chạy migration) không được làm hỏng thao tác chính
            report($e);
        }
    }

    public function actionLabel(): string
    {
        return self::ACTIONS[$this->action] ?? $this->action;
    }
}
