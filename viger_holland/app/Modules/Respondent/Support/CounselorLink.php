<?php

namespace App\Modules\Respondent\Support;

use App\Models\AdminActivity;
use App\Models\Setting;
use App\Modules\Assessment\Models\TestSession;
use Illuminate\Support\Facades\URL;

/**
 * Làm gì:   Link "Mẫu báo cáo tư vấn" có chữ ký gửi sang CRM (quiz.view_url): tư vấn viên bấm trong hồ sơ CRM là mở được,
 *           không cần đăng nhập Holland. Chữ ký theo APP_KEY nên không đoán / sửa được; kèm số phiên bản để quản trị viên
 *           "Thu hồi mọi link" (tăng phiên bản → link cũ hết hiệu lực). Trang không có họ tên, email, số điện thoại.
 * Ai gọi:   LeadPayload (gói lead/2), trang Báo cáo nội bộ (nút mở bản tư vấn), trang Gửi khách sang CRM (thu hồi).
 * Dữ liệu:  cài đặt counselor_link_version.
 */
final class CounselorLink
{
    public static function url(TestSession $session): string
    {
        return URL::signedRoute('counselor.report', ['ma' => $session->uuid, 'v' => self::version()]);
    }

    public static function version(): string
    {
        return (string) setting('counselor_link_version', '1');
    }

    public static function revokeAll(): void
    {
        $before = self::version();
        Setting::put('counselor_link_version', (string) ((int) $before + 1), 'crm');
        AdminActivity::record(AdminActivity::ACTION_UPDATE, AdminActivity::SUBJECT_SETTINGS.'.crm', null,
            'Thu hồi mọi link báo cáo tư vấn đã gửi sang CRM', ['counselor_link_version' => $before], ['counselor_link_version' => self::version()]);
    }
}
