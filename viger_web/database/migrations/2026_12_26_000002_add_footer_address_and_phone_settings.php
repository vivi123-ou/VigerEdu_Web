<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;

/** Thêm 2 ô Footer vào admin > Cài đặt (nhóm Footer): địa chỉ, số điện thoại. Không đụng ô đã có. */
return new class extends Migration
{
    public function up(): void
    {
        Setting::firstOrCreate(['key' => 'footer_address'], [
            'value' => 'VP6, Đường Châu Thới, Phường Hòa Hưng, TP.HCM (khu vực Cư xá Bắc Hải).',
            'group' => 'footer',
            'type' => 'textarea',
            'label' => 'Địa chỉ ở Footer',
        ]);
        Setting::firstOrCreate(['key' => 'footer_address_en'], [
            'value' => 'VP6, Chau Thoi Street, Hoa Hung Ward, Ho Chi Minh City (Bac Hai Residential Area).',
            'group' => 'footer',
            'type' => 'textarea',
            'label' => 'Địa chỉ ở Footer (tiếng Anh, trống => dùng bản tiếng Việt)',
        ]);
        Setting::firstOrCreate(['key' => 'footer_phone'], [
            'value' => '(028) 38181287 - 081 99499 68',
            'group' => 'footer',
            'type' => 'text',
            'label' => 'Số điện thoại ở Footer (nhiều số ngăn cách bằng " - ")',
        ]);
    }

    public function down(): void
    {
        Setting::whereIn('key', ['footer_address', 'footer_address_en', 'footer_phone'])->delete();
    }
};
