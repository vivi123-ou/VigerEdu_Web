<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageEducationLandingPage;
use App\Filament\Resources\Banners\Schemas\BannerForm;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use App\Support\EducationLandingPage;
use App\Support\LocalizedUrl;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class EducationLandingAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->actingAs(User::factory()->create(['role' => 'ADMIN', 'active' => true]));
        Filament::setCurrentPanel('admin');
    }

    public function test_defaults_render_like_before_in_both_languages(): void
    {
        $this->get('/giao-duc-tai-duc')
            ->assertOk()
            ->assertSee('Giáo dục tại Đức')
            ->assertSee('Tại Sao Sinh Viên Yêu Thích Nước Đức?')
            ->assertSee('Miễn Phí 100% Học Phí')
            ->assertSee(EducationLandingPage::DEFAULT_HERO_IMAGE)
            ->assertSee(EducationLandingPage::DEFAULT_OVERVIEW_IMAGE);

        $this->get(LocalizedUrl::path('/giao-duc-tai-duc', 'en'))
            ->assertOk()
            ->assertSee('STUDY IN GERMANY')
            ->assertSee('100% Tuition-Free')
            ->assertDontSee('Miễn Phí 100% Học Phí');
    }

    public function test_admin_can_replace_images_text_and_features(): void
    {
        Livewire::test(ManageEducationLandingPage::class)
            ->assertOk()
            ->fillForm([
                'edu_landing_hero_title' => 'HỌC Ở ĐỨC',
                'edu_landing_hero_image' => UploadedFile::fake()->image('hero.jpg', 1600, 900),
                'edu_landing_overview_image' => UploadedFile::fake()->image('overview.png', 800, 600),
            ])
            ->set('data.edu_landing_features', [
                ['title' => 'Thẻ mới', 'body' => 'Nội dung thẻ mới', 'icon' => 'globe'],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        foreach (ManageEducationLandingPage::IMAGE_KEYS as $key) {
            $this->assertStringStartsWith('education/', (string) Setting::get($key), $key);
            Storage::disk('public')->assertExists(Setting::get($key));
        }

        $this->get('/giao-duc-tai-duc')
            ->assertOk()
            ->assertSee('HỌC Ở ĐỨC')
            ->assertSee('Thẻ mới')
            ->assertDontSee('Miễn Phí 100% Học Phí')
            ->assertSee(Storage::disk('public')->url(Setting::get('edu_landing_hero_image')), false)
            ->assertSee(Storage::disk('public')->url(Setting::get('edu_landing_overview_image')), false);
    }

    public function test_english_edit_changes_text_only(): void
    {
        Setting::set('edu_landing_hero_image', 'education/hero.jpg', 'education_landing', 'image');

        Livewire::test(ManageEducationLandingPage::class, ['editLocale' => 'en'])
            ->assertOk()
            ->fillForm(['edu_landing_hero_title' => 'GERMANY FOR STUDENTS'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('GERMANY FOR STUDENTS', EducationLandingPage::get('edu_landing_hero_title', 'en'));
        $this->assertSame('GIÁO DỤC TẠI ĐỨC', EducationLandingPage::get('edu_landing_hero_title', 'vi'));
        $this->assertSame('education/hero.jpg', Setting::get('edu_landing_hero_image'));
    }

    public function test_image_over_limit_is_rejected(): void
    {
        Livewire::test(ManageEducationLandingPage::class)
            ->fillForm(['edu_landing_hero_image' => UploadedFile::fake()->image('big.jpg')->size(BannerForm::maxUploadKb() + 100)])
            ->call('save')
            ->assertHasFormErrors(['edu_landing_hero_image']);
    }

    public function test_static_page_record_redirects_to_dedicated_admin(): void
    {
        $page = Page::create(['title' => ['vi' => 'Giáo dục tại Đức'], 'slug' => 'giao-duc-tai-duc', 'is_published' => true]);

        Livewire::test(EditPage::class, ['record' => $page->getKey()])
            ->assertRedirect(ManageEducationLandingPage::getUrl());
    }

    public function test_static_page_record_is_used_until_admin_saves(): void
    {
        Page::create([
            'title' => ['vi' => 'Tiêu đề cũ từ Trang tĩnh'],
            'slug' => 'giao-duc-tai-duc',
            'subtitle' => ['vi' => 'Mô tả cũ'],
            'content' => ['vi' => '<p>Đoạn một.</p><p>Đoạn hai.</p>'],
            'banner_image' => 'https://example.com/banner-cu.jpg',
            'is_published' => true,
        ]);

        $this->get('/giao-duc-tai-duc')
            ->assertSee('Tiêu đề cũ từ Trang tĩnh')
            ->assertSee('Mô tả cũ')
            ->assertSee('Đoạn một.')
            ->assertSee('Đoạn hai.')
            ->assertSee('https://example.com/banner-cu.jpg');

        // Form quản trị mở ra với nội dung đang hiển thị
        Livewire::test(ManageEducationLandingPage::class)
            ->assertSchemaStateSet(['edu_landing_hero_title' => 'Tiêu đề cũ từ Trang tĩnh'])
            ->fillForm([
                'edu_landing_hero_title' => 'Tiêu đề mới',
                'edu_landing_hero_image' => UploadedFile::fake()->image('moi.jpg'),
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get('/giao-duc-tai-duc')
            ->assertSee('Tiêu đề mới')
            ->assertDontSee('Tiêu đề cũ từ Trang tĩnh')
            ->assertDontSee('https://example.com/banner-cu.jpg');
    }
}
