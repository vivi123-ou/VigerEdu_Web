<?php

use App\Models\Page;
use Illuminate\Database\Migrations\Migration;

/** Thêm trang tĩnh "Chương trình học" vào Nội dung Website › Trang tĩnh (trang được sửa ở trang quản trị riêng). */
return new class extends Migration
{
    public function up(): void
    {
        if (Page::where('slug', 'chuong-trinh-hoc')->exists()) {
            return;
        }

        Page::create([
            'title' => ['vi' => 'Chương trình học', 'en' => 'Study Programmes'],
            'slug' => 'chuong-trinh-hoc',
            'subtitle' => ['vi' => 'Hiểu ngành học – Khám phá trường đại học – Kiến tạo tương lai nghề nghiệp.'],
            'content' => ['vi' => '<p>Nội dung trang được quản trị ở trang riêng (bấm Sửa).</p>'],
            'sections' => [],
            'meta_description' => ['vi' => 'Khám phá các nhóm ngành, trường đại học theo 16 bang, chương trình Cử nhân và Thạc sĩ tại Đức cùng VIGER EDU.'],
            'is_published' => true,
        ]);
    }

    public function down(): void
    {
        Page::where('slug', 'chuong-trinh-hoc')->delete();
    }
};
