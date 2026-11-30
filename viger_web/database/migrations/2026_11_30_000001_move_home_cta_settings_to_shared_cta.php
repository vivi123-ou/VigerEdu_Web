<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Khối kêu gọi cuối trang chuyển sang quản trị chung (App\Support\CtaSection).
 * Nội dung admin đã sửa ở Trang chủ (home_cta_*) được chép sang key chung cta_*;
 * các key CTA riêng của từng trang cũ được xóa.
 */
return new class extends Migration
{
    private const FIELDS = ['pretitle', 'title', 'description', 'button_text', 'button_url'];

    public function up(): void
    {
        foreach (self::FIELDS as $field) {
            foreach (['', '_en'] as $suffix) {
                $old = DB::table('settings')->where('key', "home_cta_{$field}{$suffix}")->first();
                $newKey = "cta_{$field}{$suffix}";

                if ($old && filled($old->value) && ! DB::table('settings')->where('key', $newKey)->exists()) {
                    DB::table('settings')->insert([
                        'key' => $newKey,
                        'value' => $old->value,
                        'group' => 'cta',
                        'type' => 'text',
                        'label' => "Khối kêu gọi cuối trang ({$newKey})",
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    Cache::forget("site_setting_{$newKey}");
                }
            }
        }

        DB::table('settings')
            ->where('key', 'like', 'home\_cta\_%')
            ->orWhere('key', 'like', 'programs\_cta\_%')
            ->delete();
    }

    public function down(): void
    {
        // Không khôi phục các key cũ
    }
};
