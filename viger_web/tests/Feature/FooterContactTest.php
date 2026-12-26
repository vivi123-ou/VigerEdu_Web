<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FooterContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_footer_shows_address_and_phones_as_links(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('VP6, Đường Châu Thới, Phường Hòa Hưng, TP.HCM (khu vực Cư xá Bắc Hải).')
            ->assertSee('<a href="tel:02838181287">(028) 38181287</a> - <a href="tel:0819949968">081 99499 68</a>', false);
    }

    public function test_footer_uses_values_from_settings_admin_and_contact_page_is_untouched(): void
    {
        Setting::set('footer_address', 'Địa chỉ mới từ admin', 'footer');
        Setting::set('footer_phone', '0900 000 000', 'footer');

        $this->get('/')->assertSee('Địa chỉ mới từ admin')->assertSee('href="tel:0900000000"', false);
        $this->get('/lien-he')->assertSee('6 Phùng Khắc Khoan');
    }

    public function test_footer_address_in_english_mode(): void
    {
        $this->withSession(['locale' => 'en'])->get('/')->assertSee('VP6, Chau Thoi Street, Hoa Hung Ward');
    }

    public function test_migration_adds_footer_settings_without_overwriting(): void
    {
        Setting::set('footer_phone', '0123', 'footer');
        (require database_path('migrations/2026_12_26_000002_add_footer_address_and_phone_settings.php'))->up();

        $this->assertSame('0123', Setting::where('key', 'footer_phone')->value('value'));
        $this->assertSame('footer', Setting::where('key', 'footer_address')->value('group'));
    }
}
