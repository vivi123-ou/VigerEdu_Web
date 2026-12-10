<?php

namespace App\Modules\Content\Filament\Pages;

use App\Filament\Pages\ContentSettingsPage;

/**
 * Làm gì:   Trang "Mẫu báo cáo tư vấn": chữ trong báo cáo dành cho tư vấn viên (khuôn mẫu SII) – mô tả 6 nhóm theo 4 cột
 *           (sở thích, hoạt động, kỹ năng tiềm năng, giá trị) và câu mở đầu cuộc gọi. Ô khai báo ở config/admin_content.php
 *           (khóa 'counselor_layout'); để trống một ô thì dùng chữ mặc định.
 * Ai gọi:   Filament (/admin/bao-cao-tu-van-chu). Quyền: catalog.manage.
 * Dữ liệu:  settings (counsel_*); lịch sử ở admin_activities (settings.counselor_layout).
 */
class CounselorLayoutPage extends ContentSettingsPage
{
    protected static ?string $slug = 'bao-cao-tu-van-chu';

    protected static string $menuKey = 'counselor-layout';

    protected static string $contentKey = 'counselor_layout';
}
