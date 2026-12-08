<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageConsultProcessPage;
use App\Models\Page;
use App\Filament\Resources\Pages\PageResource;
use App\Models\Setting;
use App\Models\User;
use App\Support\ConsultProcessPage;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ConsultProcessAdminTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAdmin(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'ADMIN', 'active' => true]));
        Filament::setCurrentPanel('admin');
    }

    public function test_admin_page_is_reachable_in_both_languages(): void
    {
        $this->actingAsAdmin();

        $this->get(ManageConsultProcessPage::getUrl())->assertOk()->assertSee('Hai lộ trình');
        $this->get(ManageConsultProcessPage::getUrl(['lang' => 'en']))->assertOk();
    }

    public function test_static_page_edit_opens_dedicated_admin_page(): void
    {
        $this->actingAsAdmin();
        $page = Page::create(['title' => 'Quy trình tư vấn', 'slug' => 'tu-van/quy-trinh-tu-van', 'content' => '', 'is_published' => true]);

        $this->get(PageResource::getUrl('index'))->assertSee('Có trang quản trị riêng');
        $this->get(PageResource::getUrl('edit', ['record' => $page]))->assertRedirect(ManageConsultProcessPage::getUrl());
    }

    public function test_vietnamese_edits_are_saved_and_shown(): void
    {
        $this->actingAsAdmin();

        $component = Livewire::test(ManageConsultProcessPage::class)
            ->assertSchemaStateSet(['consult_process_hero_title' => 'QUY TRÌNH TƯ VẤN TOÀN DIỆN DU HỌC ĐỨC CÙNG VIGER EDU']);

        $steps = $component->get('data.consult_process_steps');
        $firstKey = array_key_first($steps);

        $component
            ->fillForm([
                'consult_process_hero_title' => 'TIÊU ĐỀ MỚI',
                "consult_process_steps.{$firstKey}.items" => "Ý thứ nhất\n\nÝ thứ hai",
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('TIÊU ĐỀ MỚI', Setting::get('consult_process_hero_title'));
        $this->assertSame(['Ý thứ nhất', 'Ý thứ hai'], ConsultProcessPage::get('consult_process_steps', 'vi')[0]['items']);
        $this->assertCount(2, ConsultProcessPage::get('consult_process_pathways', 'vi'));
        $this->assertCount(5, ConsultProcessPage::get('consult_process_pathways', 'vi')[0]['steps']);

        $this->get('/tu-van/quy-trinh-tu-van')
            ->assertSee('TIÊU ĐỀ MỚI')
            ->assertSee('Ý thứ hai')
            ->assertSee('Khám phá bản thân &amp; hướng nghiệp', false);
    }

    public function test_english_edits_do_not_touch_vietnamese(): void
    {
        $this->actingAsAdmin();

        Livewire::withQueryParams(['lang' => 'en'])
            ->test(ManageConsultProcessPage::class)
            ->assertSchemaStateSet(['consult_process_hero_title' => 'CONSULTING PROCESS: STUDY IN GERMANY WITH VIGER EDU'])
            ->fillForm(['consult_process_hero_title' => 'NEW ENGLISH TITLE'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('NEW ENGLISH TITLE', Setting::get('consult_process_hero_title_en'));
        $this->assertNull(Setting::get('consult_process_hero_title'));
        $this->assertSame('NEW ENGLISH TITLE', ConsultProcessPage::get('consult_process_hero_title', 'en'));
        $this->assertSame('https://holland.viger.edu.vn/', ConsultProcessPage::get('consult_process_hero_links', 'en')[0]['url']);
        $this->withSession(['locale' => 'en'])->get('/consulting/consulting-process')
            ->assertOk()
            ->assertSee('NEW ENGLISH TITLE');
        $this->withSession(['locale' => 'en'])->get('/consulting/consulting-process')
            ->assertOk()
            ->assertSee('NEW ENGLISH TITLE');
        $this->assertSame('Competency gap analysis', ConsultProcessPage::get('consult_process_pathways', 'en')[1]['steps'][1]['title']);
    }
}
