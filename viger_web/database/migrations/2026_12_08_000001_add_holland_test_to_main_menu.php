<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Thêm mục "Trắc nghiệm Holland" vào Menu chính, trỏ tới holland.viger.edu.vn (hợp đồng kết nối mục 4:
 * link có ?utm_source=viger.edu.vn để Holland biết khách đến từ web chính).
 * Địa chỉ dùng chung với các chỗ khác của web chính (banner kêu gọi, chuyển trang chủ, CRM): config('crm.holland_url'),
 * tức CRM_HOLLAND_URL trong .env. Đã có mục này (slug trac-nghiem-holland) thì không thêm trùng.
 * Sau khi chạy, admin sửa tên, link, thứ tự hoặc ẩn mục này ở trang Chuyên mục như các mục menu khác.
 */
return new class extends Migration
{
    private const SLUG = 'trac-nghiem-holland';

    public function up(): void
    {
        if (DB::table('categories')->where('slug', self::SLUG)->exists()) {
            return;
        }

        DB::table('categories')->insert([
            'name' => json_encode(['vi' => 'Trắc nghiệm Holland', 'en' => 'Career Test'], JSON_UNESCAPED_UNICODE),
            'slug' => self::SLUG,
            'menu_group' => 'main',
            'parent_id' => null,
            'url' => rtrim((string) config('crm.holland_url'), '/').'/?utm_source=viger.edu.vn',
            'is_in_menu' => true,
            'sort_order' => (int) DB::table('categories')->where('menu_group', 'main')->max('sort_order') + 1,
        ]);
    }

    public function down(): void
    {
        DB::table('categories')->where('slug', self::SLUG)->delete();
    }
};
