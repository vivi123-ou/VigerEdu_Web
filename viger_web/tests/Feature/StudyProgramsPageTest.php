<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageStudyProgramsPage;
use App\Filament\Resources\Pages\PageResource;
use App\Models\Page;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StudyProgramsPageTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAdmin(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'ADMIN', 'active' => true]));
        Filament::setCurrentPanel('admin');
    }

    public function test_static_page_renders_in_both_languages(): void
    {
        $this->get('/chuong-trinh-hoc')->assertOk()
            ->assertSee('Năm hướng khám phá chương trình học')
            ->assertSee('So sánh chương trình học')
            ->assertSee('/images/study-programs/tile-1.webp', false)
            ->assertSee(url('/blog').'?category=28', false);

        $this->withSession(['locale' => 'en'])->get('/study-programs')->assertOk()
            ->assertSee('Five ways to explore study programmes')
            ->assertSee('Start by understanding yourself')
            ->assertDontSee('Năm hướng khám phá');
    }

    public function test_static_page_edit_opens_dedicated_admin_page(): void
    {
        $this->actingAsAdmin();
        $page = Page::firstOrCreate(['slug' => 'chuong-trinh-hoc'], ['title' => 'Chương trình học', 'content' => '', 'is_published' => true]);

        $this->get(PageResource::getUrl('index'))->assertSee('Chương trình học');
        $this->get(PageResource::getUrl('edit', ['record' => $page]))->assertRedirect(ManageStudyProgramsPage::getUrl());
        $this->get(ManageStudyProgramsPage::getUrl())->assertOk();
        $this->get(ManageStudyProgramsPage::getUrl(['lang' => 'en']))->assertOk();
    }

    public function test_edits_are_saved_per_language(): void
    {
        $this->actingAsAdmin();

        Livewire::test(ManageStudyProgramsPage::class)
            ->fillForm(['sp_hero_title' => 'Tiêu đề mới'])
            ->call('save')->assertHasNoFormErrors();

        Livewire::withQueryParams(['lang' => 'en'])->test(ManageStudyProgramsPage::class)
            ->fillForm(['sp_hero_title' => 'New title'])
            ->call('save')->assertHasNoFormErrors();

        $this->get('/chuong-trinh-hoc')->assertSee('Tiêu đề mới')->assertDontSee('New title');
        $this->withSession(['locale' => 'en'])->get('/study-programs')->assertSee('New title');
    }
}
