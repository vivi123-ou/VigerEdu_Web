<?php

namespace Tests\Feature\Assessment;

use App\Models\User;
use App\Modules\Assessment\Filament\Pages\TestSettings;
use App\Modules\Assessment\Models\TestConfigVersion;
use App\Modules\Assessment\Support\TestConfig;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SettingSeeder;
use Database\Seeders\TestConfigSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Trang "Cài đặt bài test" (Filament): lưu theo phiên bản, ghi rõ ô nào đổi, kiểm tra dữ liệu, quay lại bản cũ;
 * có 6 câu mỗi trang và chữ của 5 mức sao.
 */
class TestSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([SettingSeeder::class, RoleSeeder::class, TestConfigSeeder::class]);
        $this->actingAs(User::factory()->create());
    }

    public function test_page_shows_items_per_page_star_labels_help_and_history(): void
    {
        $this->get(route('filament.admin.pages.test-settings'))
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('Cấu hình đề thi', false)
            ->assertSee('Đề có bao nhiêu câu')
            ->assertSee('Mỗi trang hiện mấy câu')
            ->assertSee('Chữ hiện cạnh số sao')
            ->assertSeeInOrder(['1 sao', '5 sao'])
            ->assertSee('Cách bốc đề')
            ->assertSee('Độ tin cậy bài làm')
            ->assertSee('Lịch sử phiên bản');

        Livewire::test(TestSettings::class)
            ->assertSchemaStateSet(['items_per_page' => 6, 'likert_labels' => TestConfig::DEFAULTS['likert_labels']])
            ->assertCanSeeTableRecords(TestConfigVersion::all());
    }

    public function test_settings_are_grouped_by_who_they_affect_and_no_setting_is_left_out(): void
    {
        $placed = collect(TestSettings::LAYOUT)->flatMap(fn (array $tab) => collect($tab['sections'])->flatMap(fn (array $section) => $section[1]));

        $this->assertSame(['Bài làm', 'Kết quả cho khách', 'Báo cáo tư vấn', 'Kỹ thuật'], array_keys(TestSettings::LAYOUT));
        $this->assertEqualsCanonicalizing(array_keys(TestSettings::allFields()), $placed->all(), 'Mỗi ô của TestConfig::FIELDS nằm đúng một chỗ');
        $this->assertSame($placed->count(), $placed->unique()->count());

        $this->get(route('filament.admin.pages.test-settings'))
            ->assertSeeInOrder(['Bài làm', 'Kết quả cho khách', 'Báo cáo tư vấn', 'Kỹ thuật'])
            ->assertSee('Mặc định: 6')
            ->assertSee('Khách không thấy các mục này.');
    }

    public function test_deleting_a_threshold_row_asks_first(): void
    {
        // Thùng rác ở bảng mốc điểm hỏi lại bằng hộp xác nhận của trình duyệt; bấm "Hủy" thì không gửi lệnh xóa.
        $this->get(route('filament.admin.pages.test-settings', ['the' => 'bao-cao-tu-van']))
            ->assertOk()
            ->assertSee('x-on:click.capture', false)
            ->assertSee('window.confirm', false)
            ->assertSee('stopImmediatePropagation', false);
    }

    public function test_one_option_share_is_shown_in_percent_but_saved_as_a_fraction(): void
    {
        Livewire::test(TestSettings::class)
            ->assertSchemaStateSet(['one_option_share' => 90.0])
            ->fillForm(['one_option_share' => 80])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertEqualsWithDelta(0.8, TestConfig::get('one_option_share'), 0.0001);

        Livewire::test(TestSettings::class)
            ->fillForm(['one_option_share' => 30])
            ->call('save')
            ->assertHasFormErrors(['one_option_share']);
    }

    public function test_saving_creates_a_new_version_and_restoring_brings_back_the_old_values(): void
    {
        $original = TestConfig::currentVersion();

        Livewire::test(TestSettings::class)
            ->fillForm(['items_per_page' => 4])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $this->assertSame(4, TestConfig::get('items_per_page'));
        $this->assertSame(2, TestConfigVersion::count());
        $this->assertStringContainsString('Mỗi trang hiện mấy câu: 6 → 4', TestConfig::currentVersion()->note);
        $this->assertSame(auth()->id(), TestConfig::currentVersion()->user_id);

        Livewire::test(TestSettings::class)
            ->callTableAction('restore', $original)
            ->assertSchemaStateSet(['items_per_page' => 6]);

        $this->assertSame(6, TestConfig::get('items_per_page'));
        $this->assertSame(3, TestConfigVersion::count(), 'Quay lại cũng lưu thành phiên bản mới, không xóa lịch sử');
    }

    public function test_saving_without_changes_does_not_add_a_version(): void
    {
        Livewire::test(TestSettings::class)->call('save')->assertHasNoFormErrors();

        $this->assertSame(1, TestConfigVersion::count());
    }

    public function test_invalid_values_are_rejected_and_nothing_is_saved(): void
    {
        Livewire::test(TestSettings::class)
            ->fillForm(['items_per_page' => 0, 'min_distinct_facets' => 9])
            ->call('save')
            ->assertHasFormErrors(['items_per_page', 'min_distinct_facets']);

        Livewire::test(TestSettings::class)
            ->fillForm(['likert_labels' => ['Một', '', 'Ba', 'Bốn', 'Năm']])
            ->call('save')
            ->assertHasFormErrors(['likert_labels.1']);

        $this->assertSame(1, TestConfigVersion::count());
        $this->assertSame(6, TestConfig::get('items_per_page'));
    }

    public function test_band_table_must_end_at_five(): void
    {
        Livewire::test(TestSettings::class)
            ->fillForm(['bands' => [['max' => 2.5, 'label' => 'Thấp'], ['max' => 4, 'label' => 'Cao']]])
            ->call('save')
            ->assertHasFormErrors(['bands']);

        $this->assertSame(1, TestConfigVersion::count());
    }

    public function test_only_people_with_permission_can_open_or_save(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_COUNSELOR]));

        $this->get(route('filament.admin.pages.test-settings'))->assertNotFound();
        $this->assertFalse(TestSettings::canAccess());
    }
}
