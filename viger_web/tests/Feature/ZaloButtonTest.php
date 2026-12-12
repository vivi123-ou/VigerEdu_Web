<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ZaloButtonTest extends TestCase
{
    use RefreshDatabase;

    public function test_zalo_button_shows_next_to_chatbot(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('class="zalo-float" href="https://zalo.me/0819949968"', false);
    }

    public function test_zalo_button_uses_admin_link(): void
    {
        Setting::set('social_zalo', 'https://zalo.me/123', 'social');
        $this->get('/')->assertSee('href="https://zalo.me/123"', false);
    }

    public function test_admin_toggles_hide_zalo_and_chatbot(): void
    {
        Setting::set('float_show_zalo', '0', 'social');
        $this->get('/')->assertDontSee('zalo-float', false)->assertSee('id="chatbot"', false);

        Setting::set('float_show_zalo', '1', 'social');
        Setting::set('float_show_chatbot', '0', 'social');
        $this->get('/')->assertSee('zalo-float', false)->assertDontSee('id="chatbot"', false);

        Setting::set('float_show_zalo', '0', 'social');
        $this->get('/')->assertDontSee('zalo-float', false)->assertDontSee('chatbot-toggle', false);
    }
}
