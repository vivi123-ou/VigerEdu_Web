<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FooterContactTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Migration đã thêm dữ liệu mẫu: xóa để mỗi test tự đặt dữ liệu
        Setting::whereIn('key', ['footer_address', 'footer_address_en', 'footer_phone'])->delete();
    }

    public function test_footer_shows_address_and_phones_from_settings(): void
    {
        Setting::set('footer_address', 'Địa chỉ từ dữ liệu', 'footer');
        Setting::set('footer_phone', '(028) 1111 - 090 222', 'footer');

        $this->get('/')->assertOk()
            ->assertSee('Địa chỉ từ dữ liệu')
            ->assertSee('<a href="tel:0281111">(028) 1111</a> - <a href="tel:090222">090 222</a>', false);
        $this->get('/lien-he')->assertSee('6 Phùng Khắc Khoan'); // trang Liên hệ không đổi
    }

    public function test_nothing_is_hardcoded_empty_settings_hide_the_block(): void
    {
        $this->get('/')->assertOk()->assertDontSee('class="foot-contact"', false)->assertDontSee('Châu Thới');
    }

    public function test_english_uses_english_address_or_falls_back_to_vietnamese(): void
    {
        Setting::set('footer_address', 'Địa chỉ tiếng Việt', 'footer');
        $this->withSession(['locale' => 'en'])->get('/')->assertSee('Địa chỉ tiếng Việt');

        Setting::set('footer_address_en', 'English address', 'footer');
        $this->withSession(['locale' => 'en'])->get('/')->assertSee('English address')->assertDontSee('Địa chỉ tiếng Việt');
    }

    public function test_migration_adds_footer_settings_without_overwriting(): void
    {
        Setting::set('footer_phone', '0123', 'footer');
        (require database_path('migrations/2026_12_26_000002_add_footer_address_and_phone_settings.php'))->up();

        $this->assertSame('0123', Setting::where('key', 'footer_phone')->value('value'));
        $this->assertStringContainsString('Châu Thới', Setting::where('key', 'footer_address')->value('value'));
        $this->assertStringContainsString('Chau Thoi', Setting::where('key', 'footer_address_en')->value('value'));
    }
}
