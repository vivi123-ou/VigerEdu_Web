<?php

namespace App\Modules\Content\Filament\Pages;

use App\Filament\Pages\ContentSettingsPage;

/**
 * Làm gì:   Trang "Báo cáo khách": mọi chữ của báo cáo kết quả xếp đúng thứ tự khách đọc – thứ tự, tên, bật/tắt từng phần;
 *           đoạn giới thiệu Holland (mặc định của Thầy) và sơ đồ 6 nhóm; tên dài 6 nhóm chỉ dùng trong báo cáo; Đọc thêm
 *           (link bài viết, lọc theo mã); Bước tiếp theo; Tải PDF, Gửi email; email gửi báo cáo; lưu ý cuối.
 *           Có giới hạn số chữ để không vỡ trang PDF, "Xem trước" với một bài làm thật gần nhất, lịch sử và quay lại bản cũ.
 *           Ô khai báo ở config/admin_content.php (khóa 'report_layout').
 * Ai gọi:   Filament (/admin/bao-cao-khach). Quyền: content.manage.
 * Dữ liệu:  settings (nhóm report); lịch sử ở admin_activities (settings.report_layout).
 */
class ReportLayoutPage extends ContentSettingsPage
{
    protected static ?string $slug = 'bao-cao-khach';

    protected static string $menuKey = 'report-layout';

    protected static string $contentKey = 'report_layout';
}
