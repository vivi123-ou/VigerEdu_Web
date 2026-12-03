<?php

/*
|--------------------------------------------------------------------------
| Cấu hình web Holland
|--------------------------------------------------------------------------
|
| Chỉ chứa giá trị kỹ thuật đọc từ .env. Mọi chữ, hình, lựa chọn mà khách
| nhìn thấy nằm trong bảng `settings` / nội dung admin (nguyên tắc "mở").
| Giá trị trong bảng `settings` được ưu tiên hơn giá trị ở đây.
|
*/

return [

    'crm' => [
        'enabled' => (bool) env('HOLLAND_CRM_ENABLED', false),
        'url' => env('HOLLAND_CRM_URL'),
        'token' => env('HOLLAND_CRM_TOKEN'),
        'timeout' => 5,
    ],

    // Xóa SĐT/email trong lượt làm bài sau khi CRM xác nhận đã nhận
    'purge_contact' => (bool) env('HOLLAND_PURGE_CONTACT', false),

    'chat_widget_url' => env('HOLLAND_CHAT_WIDGET_URL'),

    // Tài khoản quản trị đầu tiên do AdminSeeder tạo (không ghi đè nếu đã có)
    'admin' => [
        'username' => env('HOLLAND_ADMIN_USERNAME', 'admin'),
        'password' => env('HOLLAND_ADMIN_PASSWORD'),
        'name' => env('HOLLAND_ADMIN_NAME', 'Quản trị viên'),
        'email' => env('HOLLAND_ADMIN_EMAIL'),
    ],

    // Tài khoản nhân viên mẫu (không bắt buộc), do AdminSeeder tạo để thử nghiệm thu.
    // Đọc thêm tên biến cũ HOLLAND_EDITOR_* để file .env đang có vẫn chạy.
    'staff' => [
        'username' => env('HOLLAND_STAFF_USERNAME', env('HOLLAND_EDITOR_USERNAME')),
        'password' => env('HOLLAND_STAFF_PASSWORD', env('HOLLAND_EDITOR_PASSWORD')),
        'name' => env('HOLLAND_STAFF_NAME', 'Nhân viên'),
    ],

    // Vai trò và quyền: bảng roles / permissions (app/Modules/Access), không cấu hình ở đây.

    // Danh sách font admin được chọn (Google Fonts, đều hỗ trợ tiếng Việt).
    // Tên font => [kiểu dự phòng, các độ đậm cần tải]
    'fonts' => [
        'Inter' => ['sans-serif', '400;500;600;700'],
        'Work Sans' => ['sans-serif', '400;500;600;700'],
        'Playfair Display' => ['serif', '400;600;700'],
        'Be Vietnam Pro' => ['sans-serif', '400;500;600;700'],
        'Roboto' => ['sans-serif', '400;500;700'],
        'Montserrat' => ['sans-serif', '400;500;600;700'],
        'Lora' => ['serif', '400;600;700'],
        // Chữ viết tay (có đủ dấu tiếng Việt): dùng cho chữ nghiêng nổi bật và chú thích ảnh ở trang mở đầu.
        'Dancing Script' => ['cursive', '400;500;600;700'],
        'Great Vibes' => ['cursive', '400'],
        'Pacifico' => ['cursive', '400'],
    ],

    // Thư mục dữ liệu mẫu dùng cho seeder
    'seed_path' => database_path('seeders/data/holland_v3'),

    // Dữ liệu dùng chung với các hệ thống khác (regions.json: khu vực ở Đức, Ý thu thập, chốt 05/11/2026)
    'shared_seed_path' => database_path('seeders/data/shared'),

    // Sao lưu (php artisan holland:backup, mỗi đêm 02:00). BACKUP_DISK: tên ổ trong config/filesystems.php để chép bản sao ra ngoài máy chủ.
    'backup_disk' => env('BACKUP_DISK'),
    'backup_mysqldump' => env('BACKUP_MYSQLDUMP', 'mysqldump'),

];
