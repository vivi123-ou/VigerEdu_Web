<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageAboutPage;
use App\Filament\Resources\Banners\Schemas\BannerForm;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use App\Support\AboutPage;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AboutPageAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->actingAs(User::factory()->create(['role' => 'ADMIN', 'active' => true]));
        Filament::setCurrentPanel('admin');
    }

    public function test_defaults_render_with_default_images(): void
    {
        $this->get('/ve-chung-toi')
            ->assertOk()
            ->assertSee(AboutPage::DEFAULT_HERO_IMAGE, false)
            ->assertSee(AboutPage::DEFAULT_INTRO_IMAGE, false)
            ->assertSee(AboutPage::DEFAULT_HISTORY_IMAGE, false);
    }

    public function test_admin_can_replace_images_and_text(): void
    {
        Livewire::test(ManageAboutPage::class)
            ->assertOk()
            ->fillForm([
                'about_hero_title' => 'VỀ VIGER',
                'about_hero_image' => UploadedFile::fake()->image('hero.jpg', 1600, 900),
                'about_intro_image' => UploadedFile::fake()->image('intro.jpg', 800, 600),
                'about_history_image' => UploadedFile::fake()->image('history.png', 800, 600),
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        foreach (ManageAboutPage::IMAGE_KEYS as $key) {
            $path = Setting::get($key);
            $this->assertStringStartsWith('about/', (string) $path, $key);
            Storage::disk('public')->assertExists($path);
        }

        $this->get('/ve-chung-toi')
            ->assertOk()
            ->assertSee('VỀ VIGER')
            ->assertSee(Storage::disk('public')->url(Setting::get('about_hero_image')), false)
            ->assertSee(Storage::disk('public')->url(Setting::get('about_intro_image')), false)
            ->assertSee(Storage::disk('public')->url(Setting::get('about_history_image')), false)
            ->assertDontSee(AboutPage::DEFAULT_INTRO_IMAGE, false);
    }

    public function test_removing_image_falls_back_to_default(): void
    {
        Setting::set('about_intro_image', 'about/cu.jpg', 'about', 'image');

        Livewire::test(ManageAboutPage::class)
            ->fillForm(['about_intro_image' => null])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertNull(Setting::get('about_intro_image'));
        $this->get('/ve-chung-toi')->assertSee(AboutPage::DEFAULT_INTRO_IMAGE, false);
    }

    public function test_english_edit_saves_text_only_and_keeps_images(): void
    {
        Setting::set('about_hero_image', 'about/hero.jpg', 'about', 'image');

        Livewire::test(ManageAboutPage::class, ['editLocale' => 'en'])
            ->assertOk()
            ->fillForm(['about_hero_title' => 'ABOUT VIGER'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('ABOUT VIGER', AboutPage::get('about_hero_title', 'en'));
        $this->assertSame('VỀ CHÚNG TÔI', AboutPage::get('about_hero_title', 'vi'));
        $this->assertSame('about/hero.jpg', Setting::get('about_hero_image'));
    }

    public function test_values_accordion_can_be_edited(): void
    {
        Livewire::test(ManageAboutPage::class)
            ->set('data.about_values_items', [
                ['title' => 'Mục mới', 'body' => 'Nội dung mới'],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get('/ve-chung-toi')->assertSee('Mục mới')->assertSee('Nội dung mới');
    }

    public function test_static_page_record_redirects_to_dedicated_admin(): void
    {
        $page = Page::create([
            'title' => ['vi' => 'Về chúng tôi'],
            'slug' => 've-chung-toi',
            'is_published' => true,
        ]);

        Livewire::test(EditPage::class, ['record' => $page->getKey()])
            ->assertRedirect(ManageAboutPage::getUrl());
    }

    public function test_image_over_upload_limit_is_rejected_with_message(): void
    {
        $tooBigKb = BannerForm::maxUploadKb() + 100;

        Livewire::test(ManageAboutPage::class)
            ->fillForm(['about_hero_image' => UploadedFile::fake()->image('big.jpg')->size($tooBigKb)])
            ->call('save')
            ->assertHasFormErrors(['about_hero_image']);

        $this->assertNull(Setting::get('about_hero_image'));
    }
}
