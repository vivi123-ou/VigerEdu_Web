<?php

namespace App\Modules\Respondent\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Modules\Assessment\Models\TestSession;
use App\Modules\Respondent\Support\CounselorLink;
use App\Modules\Respondent\Support\CounselorReport;
use App\Modules\Respondent\Support\InternalReport;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Làm gì:   Mở "Mẫu báo cáo tư vấn" (khuôn mẫu SII) bằng link có chữ ký (từ hồ sơ khách trong CRM, hoặc nút trên báo cáo nội bộ).
 *           Sai chữ ký, link đã thu hồi, hay bài chưa nhập mã → 404 (không cho biết lý do). Ghi Lịch sử thao tác mỗi lần mở.
 *           Trang chỉ đọc, noindex, không lưu cache. Có họ tên, ngày sinh, trường; SĐT / email chỉ khi đã đăng nhập Holland.
 * Ai gọi:   route counselor.report (GET /bao-cao-tu-van/{ma}).
 * Dữ liệu:  test_sessions (qua CounselorReport), admin_activities.
 */
class CounselorReportController extends Controller
{
    public function __invoke(Request $request, string $ma): Response
    {
        abort_unless($request->hasValidSignature() && hash_equals(CounselorLink::version(), (string) $request->query('v')), 404);

        $session = TestSession::query()->where('uuid', $ma)->whereNotNull('verified_at')->whereNotNull('result')->first();
        abort_if($session === null, 404);

        AdminActivity::record(AdminActivity::ACTION_VIEW, 'report.counselor', $session->id,
            'Mở báo cáo tư vấn mã '.InternalReport::code($session).($request->user() ? '' : ' (link từ CRM)'));

        // Họ tên, ngày sinh, trường luôn hiện (để tư vấn viên biết đang đọc của ai); SĐT, email chỉ hiện khi đã đăng nhập Holland
        // với quyền tra cứu báo cáo. Mở từ link CRM thì xem liên lạc ngay trong CRM.
        $showContacts = (bool) $request->user()?->hasPermission('reports.lookup');

        return response()->view('counselor.report', ['r' => CounselorReport::make($session), 'showContacts' => $showContacts])
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'no-store, private')
            ->header('Referrer-Policy', 'no-referrer');
    }
}
