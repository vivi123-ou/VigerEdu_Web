<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Hộp tư vấn ở sidebar bài viết giờ dùng nội dung chung của khối kêu gọi (App\Support\CtaSection). */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('settings')->where('key', 'like', 'post\_detail\_cta\_%')->delete();
    }

    public function down(): void
    {
        // Không khôi phục các key cũ
    }
};
