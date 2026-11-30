<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageCtaSection;
use App\Models\Setting;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CtaSectionTest extends TestCase
{
    use RefreshDatabase;

    /** Các trang có khối kêu gọi cuối trang dùng chung. */
    private const PAGES = ['/', '/chuong-trinh-hoc', '/blog'];

    private function actingAsAdmin(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'ADMIN', 'active' => true]));
        Filament::setCurrentPanel('admin');
    }

    public function test_default_cta_shows_on_pages(): void
    {
        foreach (self::PAGES as $url) {
            $this->get($url)->assertOk()->assertSee('Khởi đầu hành trình chinh phục tương lai');
        }
    }

    public function test_one_edit_changes_every_page(): void
    {
        $this->actingAsAdmin();

        $this->get(ManageCtaSection::getUrl())->assertOk();

        Livewire::test(ManageCtaSection::class)
            ->assertSchemaStateSet(['cta_button_url' => '/lien-he'])
            ->fillForm([
                'cta_title' => 'Đăng ký tư vấn miễn phí hôm nay',
                'cta_button_text' => 'Gọi cho chúng tôi',
                'cta_button_url' => '/tu-van',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Đăng ký tư vấn miễn phí hôm nay', Setting::get('cta_title'));

        foreach (self::PAGES as $url) {
            $this->get($url)
                ->assertSee('Đăng ký tư vấn miễn phí hôm nay')
                ->assertSee('Gọi cho chúng tôi')
                ->assertDontSee('Khởi đầu hành trình chinh phục tương lai');
        }
    }

    public function test_english_version_is_edited_separately(): void
    {
        $this->actingAsAdmin();

        Livewire::withQueryParams(['lang' => 'en'])
            ->test(ManageCtaSection::class)
            ->assertSchemaStateSet(['cta_title' => 'Begin your journey toward the future'])
            ->fillForm(['cta_title' => 'Talk to an advisor today', 'cta_button_url' => '/hacked'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Talk to an advisor today', Setting::get('cta_title_en'));
        $this->assertNull(Setting::get('cta_title'));
        $this->assertNull(Setting::get('cta_button_url'));

        $this->withSession(['locale' => 'en'])->get('/en/study-programs')->assertSee('Talk to an advisor today');
        $this->withSession(['locale' => 'vi'])->get('/chuong-trinh-hoc')->assertDontSee('Talk to an advisor today');
    }

    public function test_banner_links_to_holland_by_default(): void
    {
        foreach (self::PAGES as $url) {
            $this->get($url)
                ->assertSee('class="cta-banner cta-banner--text"', false)
                ->assertSee('href="'.config('crm.holland_url').'"', false);
        }
    }

    public function test_admin_changes_banner_image_and_link(): void
    {
        Storage::fake('public');
        $this->actingAsAdmin();

        Livewire::test(ManageCtaSection::class)
            ->fillForm([
                'cta_banner_image' => [UploadedFile::fake()->image('holland.jpg', 400, 100)],
                'cta_banner_url' => 'https://holland.viger.edu.vn/khao-sat',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $path = Setting::get('cta_banner_image');
        $this->assertStringStartsWith('cta/', $path);
        Storage::disk('public')->assertExists($path);

        $this->get('/blog')
            ->assertSee('class="cta-banner cta-banner--image"', false)
            ->assertSee(Storage::disk('public')->url($path), false)
            ->assertSee('href="https://holland.viger.edu.vn/khao-sat"', false);
    }
}
