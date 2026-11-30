<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageProgramsPage;
use App\Models\Setting;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProgramsPageLocalizationTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAdmin(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'ADMIN', 'active' => true]));
        Filament::setCurrentPanel('admin');
    }

    public function test_programs_page_shows_vietnamese_by_default(): void
    {
        $this->get('/chuong-trinh-hoc')
            ->assertOk()
            ->assertSeeInOrder(['<title>', 'Chương trình Đào tạo', 'VIGER.EDU.VN</title>'], false)
            ->assertSee('CHƯƠNG TRÌNH ĐÀO TẠO')
            ->assertSee('Khởi đầu hành trình chinh phục tương lai')
            ->assertSee('Bắt đầu ngay')
            ->assertDontSee('STUDY PROGRAMS');
    }

    public function test_programs_page_shows_english_in_english_mode(): void
    {
        $this->withSession(['locale' => 'en'])
            ->get('/en/study-programs')
            ->assertOk()
            ->assertSeeInOrder(['<title>', 'Study Programs', 'VIGER.EDU.VN</title>'], false)
            ->assertSee('STUDY PROGRAMS')
            ->assertSee('A Wide Range of Options')
            ->assertSee('Get started')
            ->assertDontSee('CHƯƠNG TRÌNH ĐÀO TẠO')
            ->assertDontSee('Chưa biết chọn chương trình nào?')
            ->assertDontSee('Nhận tư vấn ngay');
    }

    public function test_admin_page_is_reachable(): void
    {
        $this->actingAsAdmin();

        $this->get(ManageProgramsPage::getUrl())->assertOk();
        $this->get(ManageProgramsPage::getUrl(['lang' => 'en']))->assertOk();
    }

    public function test_admin_vietnamese_mode_saves_hero(): void
    {
        $this->actingAsAdmin();

        Livewire::test(ManageProgramsPage::class)
            ->assertSchemaStateSet([
                'programs_main_heading' => 'CHƯƠNG TRÌNH ĐÀO TẠO',
            ])
            ->fillForm([
                'programs_main_heading' => 'CÁC CHƯƠNG TRÌNH TẠI ĐỨC',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('CÁC CHƯƠNG TRÌNH TẠI ĐỨC', Setting::get('programs_main_heading'));

        $this->get('/chuong-trinh-hoc')
            ->assertSee('CÁC CHƯƠNG TRÌNH TẠI ĐỨC');

        // Bản English vẫn dùng chữ tiếng Anh
        $this->withSession(['locale' => 'en'])->get('/en/study-programs')
            ->assertSee('STUDY PROGRAMS');
    }

    public function test_admin_edits_english_version_without_touching_vietnamese(): void
    {
        $this->actingAsAdmin();

        Livewire::withQueryParams(['lang' => 'en'])
            ->test(ManageProgramsPage::class)
            ->assertSchemaStateSet([
                'programs_main_heading' => 'STUDY PROGRAMS',
            ])
            ->fillForm([
                'programs_main_heading' => 'PROGRAMS IN GERMANY',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('PROGRAMS IN GERMANY', Setting::get('programs_main_heading_en'));
        $this->assertNull(Setting::get('programs_main_heading'));

        $this->withSession(['locale' => 'en'])->get('/en/study-programs')
            ->assertSee('PROGRAMS IN GERMANY');
        $this->withSession(['locale' => 'vi'])->get('/chuong-trinh-hoc')
            ->assertSee('CHƯƠNG TRÌNH ĐÀO TẠO')
            ->assertDontSee('PROGRAMS IN GERMANY');
    }
}
