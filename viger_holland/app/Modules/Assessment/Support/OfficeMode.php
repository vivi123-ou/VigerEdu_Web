<?php

namespace App\Modules\Assessment\Support;

use App\Models\User;
use App\Modules\Access\Permissions;
use App\Modules\Assessment\Models\TestSession;
use Illuminate\Http\Request;

/**
 * Làm gì:   Nhận biết "làm bài tại văn phòng" (Thầy yêu cầu 04/12/2026): người đang dùng trình duyệt là nhân viên đã đăng nhập
 *           và có quyền "Được mở bài làm cho khách tại văn phòng". Khi đó trang khách không áp giới hạn chống gửi dồn,
 *           và lượt làm bài có nhãn Test thì xem báo cáo không cần mã email.
 * Ai gọi:   OfficeTestController (mở bài), ReportController (bỏ bước mã), AppServiceProvider (bỏ giới hạn số lần).
 * Dữ liệu:  người đăng nhập (users, quyền theo vai trò); test_sessions.is_test.
 */
final class OfficeMode
{
    /** Trình duyệt này đang do nhân viên có quyền dùng (không giới hạn số lần ở trang khách). */
    public static function staff(Request $request): bool
    {
        $user = $request->user();

        return $user instanceof User && $user->canAccessAdmin() && $user->hasPermission(Permissions::OFFICE_TEST);
    }

    /** Lượt làm bài tại văn phòng, đang mở trên trình duyệt của nhân viên có quyền: được bỏ bước mã email. */
    public static function active(Request $request, ?TestSession $session): bool
    {
        return $session !== null && (bool) $session->is_test && self::staff($request);
    }
}
