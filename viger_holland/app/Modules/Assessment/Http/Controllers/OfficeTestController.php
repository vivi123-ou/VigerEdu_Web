<?php

namespace App\Modules\Assessment\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Assessment\Models\TestSession;
use App\Modules\Assessment\Services\AssessmentService;
use App\Modules\Assessment\Support\CurrentTest;
use App\Modules\Assessment\Support\OfficeMode;
use App\Modules\Tracking\Services\Tracker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Làm gì:   Nút "Mở bài làm cho khách" ở thanh trên trang quản trị (làm bài tại văn phòng): tạo lượt làm bài mới có nhãn Test (nguồn office,
 *           ghi nhân viên mở bài), bỏ báo cáo của khách trước trên trình duyệt này, rồi chuyển sang trang làm bài của khách.
 *           Không dùng cookie máy (mỗi khách một bộ câu ngẫu nhiên, không tránh câu của khách trước).
 * Ai gọi:   routes/web.php (POST admin/lam-bai-tai-van-phong, cần đăng nhập + quyền tests.office qua menu:office-test).
 * Dữ liệu:  test_sessions (is_test, office_user_id, source = office), session của trình duyệt.
 */
class OfficeTestController extends Controller
{
    public function __invoke(Request $request, AssessmentService $assessment, Tracker $tracker): RedirectResponse
    {
        abort_unless(OfficeMode::staff($request), 404);

        $session = $assessment->start(null, null, TestSession::SOURCE_OFFICE);
        $session->update(['is_test' => true, 'office_user_id' => $request->user()->id]);

        // Báo cáo, chìa khóa xem, câu đồng ý của khách trước trên máy này không còn dùng được.
        $request->session()->forget(['holland.report', 'holland.report_key', 'holland.consent']);
        CurrentTest::remember($request, $session);
        $tracker->record($session, 'quiz_started', ['source' => TestSession::SOURCE_OFFICE]);

        return redirect()->route('test.show');
    }
}
