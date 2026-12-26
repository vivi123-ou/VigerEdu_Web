<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;

/** Footer lấy địa chỉ, điện thoại từ trang Liên hệ (contact_address, contact_phone) => bỏ các ô riêng của Footer. */
return new class extends Migration
{
    public function up(): void
    {
        Setting::whereIn('key', ['footer_address', 'footer_address_en', 'footer_phone'])->get()->each->delete();
    }

    public function down(): void {}
};
