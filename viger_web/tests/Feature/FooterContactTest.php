<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FooterContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_footer_uses_contact_page_address_and_phones(): void
    {
        Setting::set('contact_address', "Địa chỉ trang Liên hệ\nDòng hai", 'contact');
        Setting::set('contact_phone', '(028) 1111 - 090 222', 'contact');

        $this->get('/')->assertOk()
            ->assertSeeInOrder(['Địa chỉ trang Liên hệ<br>', 'Dòng hai'], false)
            ->assertSee('<a href="tel:0281111">(028) 1111</a> - <a href="tel:090222">090 222</a>', false);
    }

    public function test_footer_shows_contact_page_defaults_when_nothing_saved(): void
    {
        $this->get('/')->assertOk()->assertSee('6 Phùng Khắc Khoan')->assertSee('href="tel:084819949968"', false);
    }

    public function test_english_footer_uses_contact_address_translation(): void
    {
        Setting::set('contact_address_en', 'English contact address', 'contact');

        $this->withSession(['locale' => 'en'])->get('/')->assertSee('English contact address');
    }

    public function test_old_footer_settings_are_removed(): void
    {
        Setting::set('footer_phone', '0123', 'footer');
        (require database_path('migrations/2026_12_27_000001_remove_footer_address_and_phone_settings.php'))->up();

        $this->assertNull(Setting::where('key', 'footer_phone')->first());
    }
}
