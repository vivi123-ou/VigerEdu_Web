<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageAboutPage;
use App\Models\User;
use App\Support\AboutPage;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AboutTeamTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->actingAs(User::factory()->create(['role' => 'ADMIN', 'active' => true]));
        Filament::setCurrentPanel('admin');
    }

    public function test_team_section_is_hidden_until_members_are_added(): void
    {
        $this->get('/ve-chung-toi')->assertOk()->assertDontSee('class="team-section"', false);
    }

    public function test_admin_adds_experts_and_they_show_as_round_avatars_with_details(): void
    {
        Storage::disk('public')->put('about/team/an.jpg', UploadedFile::fake()->image('an.jpg', 400, 400)->getContent());

        Livewire::test(ManageAboutPage::class)
            ->set('data.about_team_heading', 'Đội ngũ của VIGER')
            ->set('data.about_team_members', [
                ['name' => 'Nguyễn Văn An', 'role' => 'Cố vấn du học', 'avatar' => ['about/team/an.jpg'], 'bio' => "Đoạn một.\n\nĐoạn hai."],
                ['name' => 'Trần Thị Bình', 'role' => 'Chuyên gia hồ sơ', 'avatar' => [], 'bio' => 'Giới thiệu Bình.'],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $members = AboutPage::get('about_team_members', 'vi');
        $this->assertCount(2, $members);
        $this->assertStringStartsWith('about/team/', $members[0]['avatar']);
        Storage::disk('public')->assertExists($members[0]['avatar']);

        $this->get('/ve-chung-toi')->assertOk()
            ->assertSee('Đội ngũ của VIGER')
            ->assertSeeInOrder(['team-avatar', 'Nguyễn Văn An', 'Cố vấn du học', 'team-avatar', 'Trần Thị Bình'], false)
            ->assertSee('storage/'.$members[0]['avatar'], false)
            ->assertSee('<span class="team-initials" aria-hidden="true">B</span>', false)
            ->assertSee('Đoạn một.')
            ->assertSee('id="team-panel-0" aria-labelledby="team-tab-0" hidden', false)
            ->assertSee('id="team-panel-1" aria-labelledby="team-tab-1" hidden', false)
            ->assertDontSee('class="team-avatar is-active"', false);
    }

    public function test_english_translation_changes_role_and_bio_only(): void
    {
        Livewire::test(ManageAboutPage::class)
            ->set('data.about_team_members', [
                ['name' => 'Nguyễn Văn An', 'role' => 'Cố vấn du học', 'avatar' => [], 'bio' => 'Tiếng Việt.'],
            ])
            ->call('save');

        Livewire::test(ManageAboutPage::class, ['editLocale' => 'en'])
            ->set('data.about_team_members', [
                ['name' => 'Nguyễn Văn An', 'role' => 'Study abroad advisor', 'avatar' => [], 'bio' => 'English bio.'],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $en = AboutPage::get('about_team_members', 'en');
        $this->assertSame('Nguyễn Văn An', $en[0]['name']);
        $this->assertSame('Study abroad advisor', $en[0]['role']);
        $this->assertSame('English bio.', $en[0]['bio']);
        $this->assertSame('Cố vấn du học', AboutPage::get('about_team_members', 'vi')[0]['role']);
    }

    public function test_certificates_carousel_is_managed_in_admin(): void
    {
        $this->get('/ve-chung-toi')->assertDontSee('class="cert-section"', false);

        Storage::disk('public')->put('about/certificates/a.jpg', 'x');
        Storage::disk('public')->put('about/certificates/b.jpg', 'x');

        Livewire::test(ManageAboutPage::class)
            ->set('data.about_cert_items', [
                ['image' => ['about/certificates/a.jpg'], 'title' => 'Giấy phép tư vấn du học'],
                ['image' => ['about/certificates/b.jpg'], 'title' => 'Giấy chứng nhận đăng ký doanh nghiệp'],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get('/ve-chung-toi')->assertOk()
            ->assertSee('CHỨNG NHẬN ĐỦ ĐIỀU KIỆN')
            ->assertSee('Uy tín và pháp lý')
            ->assertSeeInOrder(['cert-card is-current', 'storage/about/certificates/a.jpg', 'Giấy phép tư vấn du học', 'storage/about/certificates/b.jpg'], false)
            ->assertSee('data-cert-next', false);
    }
}
