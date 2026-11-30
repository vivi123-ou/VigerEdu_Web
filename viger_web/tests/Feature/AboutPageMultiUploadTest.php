<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageAboutPage;
use App\Models\Setting;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AboutPageMultiUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->actingAs(User::factory()->create(['role' => 'ADMIN', 'active' => true]));
        Filament::setCurrentPanel('admin');
    }

    /** Tải ảnh ở tab Banner, sang tab Giới thiệu tải ảnh khác, rồi mới lưu: cả hai ảnh đều được lưu. */
    public function test_upload_in_two_tabs_then_save_keeps_both(): void
    {
        $lw = Livewire::test(ManageAboutPage::class)
            ->set('data.about_hero_image', [UploadedFile::fake()->image('hero.jpg')])
            ->set('data.about_intro_image', [UploadedFile::fake()->image('intro.jpg')]);
        $lw->call('save')->assertHasNoFormErrors();
        $this->assertNotNull(Setting::get('about_hero_image'));
        $this->assertNotNull(Setting::get('about_intro_image'));
    }

    /** Lưu sau mỗi lần tải ảnh: ảnh đã lưu trước đó không bị mất. */
    public function test_saving_after_each_upload_keeps_earlier_image(): void
    {
        $lw = Livewire::test(ManageAboutPage::class)
            ->set('data.about_hero_image', [UploadedFile::fake()->image('hero.jpg')])
            ->call('save');
        $lw->set('data.about_intro_image', [UploadedFile::fake()->image('intro.jpg')])
            ->call('save')->assertHasNoFormErrors();
        $this->assertNotNull(Setting::get('about_hero_image'));
        $this->assertNotNull(Setting::get('about_intro_image'));
    }
}
