<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageConsultLandingPage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use App\Support\ConsultLandingPage;
use App\Support\LocalizedUrl;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ConsultLandingAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->actingAs(User::factory()->create(['role' => 'ADMIN', 'active' => true]));
        Filament::setCurrentPanel('admin');
    }

    public function test_defaults_render_in_both_languages(): void
    {
        $this->get('/tu-van')
            ->assertOk()
            ->assertSee('TƯ VẤN DU HỌC')
            ->assertSee('Điều kiện du học hệ Đại học')
            ->assertSee(e(ConsultLandingPage::DEFAULT_HERO_IMAGE), false);

        $this->get(LocalizedUrl::path('/tu-van', 'en'))
            ->assertOk()
            ->assertSee('STUDY ABROAD CONSULTING')
            ->assertSee('Requirements for Bachelor Studies')
            ->assertDontSee('TƯ VẤN DU HỌC');
    }

    public function test_admin_can_replace_images_text_and_lists(): void
    {
        Livewire::test(ManageConsultLandingPage::class)
            ->assertOk()
            ->fillForm([
                'consult_landing_hero_title' => 'TƯ VẤN MỚI',
                'consult_landing_hero_image' => UploadedFile::fake()->image('hero.jpg', 1600, 900),
                'consult_landing_requirements_image' => UploadedFile::fake()->image('req.png', 800, 600),
            ])
            ->set('data.consult_landing_steps', [
                ['title' => 'Bước mới', 'body' => 'Nội dung bước', 'icon' => 'chat'],
            ])
            ->set('data.consult_landing_requirements', [
                ['title' => 'Điều kiện mới', 'body' => 'Chi tiết'],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $hero = Setting::get('consult_landing_hero_image');
        $this->assertNotEmpty($hero);
        Storage::disk('public')->assertExists($hero);

        $this->get('/tu-van')
            ->assertOk()
            ->assertSee('TƯ VẤN MỚI')
            ->assertSee('Bước mới')
            ->assertSee('Điều kiện mới')
            ->assertSee($hero)
            ->assertDontSee('Hoàn thiện Hồ sơ');
    }

    public function test_english_edit_changes_text_only(): void
    {
        Livewire::withQueryParams(['lang' => 'en'])
            ->test(ManageConsultLandingPage::class)
            ->fillForm(['consult_landing_hero_title' => 'NEW CONSULTING'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get(LocalizedUrl::path('/tu-van', 'en'))->assertSee('NEW CONSULTING');
        $this->get('/tu-van')->assertSee('TƯ VẤN DU HỌC')->assertDontSee('NEW CONSULTING');
    }

    public function test_static_page_redirects_to_dedicated_admin(): void
    {
        $this->assertSame(ManageConsultLandingPage::class, EditPage::DEDICATED_ADMIN_PAGES['tu-van']);

        $page = Page::create(['slug' => 'tu-van', 'title' => ['vi' => 'Tư vấn'], 'is_active' => true]);

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->assertRedirect(ManageConsultLandingPage::getUrl());
    }
}
