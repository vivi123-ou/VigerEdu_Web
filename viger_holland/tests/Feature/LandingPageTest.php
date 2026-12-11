<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Modules\Assessment\Models\Major;
use App\Modules\Assessment\Support\TestConfig;
use App\Modules\Content\Filament\Pages\IntroPage;
use App\Support\IntroBlocks;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Trang giới thiệu dạng bài giới thiệu (Vân chốt 03/12/2026): khung ảnh John L. Holland chỉnh cỡ ở admin,
 * Holland là ai, 6 nhóm và lục giác kèm ngành tại Đức, bài làm mẫu, nút làm bài cuối trang; nâng cấp máy chủ đang chạy.
 */
class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_landing_reads_like_an_article_before_the_start_button(): void
    {
        $this->get(route('home'))->assertOk()
            ->assertSeeInOrder([
                'Bạn hợp với hướng ngành nào khi',
                'John L. Holland',
                'Trắc nghiệm Holland là gì?',
                'Trắc nghiệm Holland Code được xây dựng dựa trên lý thuyết lựa chọn nghề nghiệp',
                '6 nhóm sở thích trong mật mã Holland',
                'img/holland/luc-giac-riasec.jpg',
                'Bài trắc nghiệm của VIGER EDU',
                'Cách làm bài',
                'Câu hỏi thường gặp',
                'Sẵn sàng tìm mật mã Holland của bạn?',
            ], false)
            ->assertSee('css/trang-chu.css', false)
            ->assertSee('family=Dancing+Script', false)
            ->assertDontSee('{so_cau}')
            ->assertDontSee('Trắc nghiệm Holland · RIASEC');
    }

    public function test_sample_question_uses_the_real_star_labels_and_question_count(): void
    {
        $labels = ['Không hề', 'Ít', 'Tạm', 'Khá', 'Rất'];
        TestConfig::save(['likert_labels' => $labels, 'items_per_group' => 5] + TestConfig::current(), null, 'Đổi nhãn sao');

        $this->get(route('home'))->assertOk()
            ->assertSee('Tôi thích lắp một mô hình cơ khí từ các bộ phận rời.')
            ->assertSeeInOrder($labels)
            ->assertSee('Thông qua bảng trắc nghiệm 30 câu hỏi')
            ->assertSee('30 câu hỏi ngắn');
    }

    public function test_bottom_button_starts_the_test_and_keeps_the_ad_source(): void
    {
        $page = $this->get(route('home').'?utm_source=zalo')->assertOk()->getContent();

        $this->assertSame(2, substr_count($page, 'action="'.route('test.start').'"'), 'Nút ở banner và nút cuối trang');
        $this->assertSame(2, substr_count($page, 'name="utm_source" value="zalo"'));
    }

    public function test_group_cards_list_german_majors_from_the_catalog_and_follow_the_verified_switch(): void
    {
        $major = Major::query()->where('is_active', true)->get()->first(fn (Major $m) => str_starts_with((string) ($m->holland_codes[0] ?? ''), 'R'));
        $this->assertNotNull($major);

        $this->get(route('home'))->assertSee('Ngành tại Đức nên tìm hiểu')->assertSee($major->name_vi);

        // Bật "Chỉ gợi ý ngành đã kiểm tra nguồn chính thức": chưa ngành nào được kiểm tra thì không hiện danh sách ngành.
        TestConfig::save(['only_verified_majors' => true] + TestConfig::current(), null, 'Chỉ ngành đã kiểm tra');
        $this->get(route('home'))->assertDontSee('Ngành tại Đức nên tìm hiểu');

        $major->update(['is_verified' => true]);
        $this->get(route('home'))->assertSee($major->name_vi);
    }

    public function test_hero_frame_size_shape_and_caption_come_from_admin(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(IntroPage::class)->fillForm([
            'banner_image_width' => 55, 'banner_image_ratio' => '1/1', 'banner_image_fit' => 'contain', 'banner_image_focus' => 'center',
            'banner_image_align' => 'left', 'banner_image_radius' => 0, 'banner_image_frame' => false,
            'banner_image_caption' => 'Chân dung mới', 'banner_image_credit' => 'Ảnh: Thư viện VIGER',
        ])->call('save')->assertHasNoFormErrors();

        $this->get(route('home'))->assertOk()
            ->assertSee('--frame-w:55%;--frame-ratio:1/1;--frame-fit:contain;--frame-focus:center center;--frame-r:0px', false)
            ->assertSee('hero-frame--left', false)
            ->assertDontSee('hero-frame--decor', false)
            ->assertSee('Chân dung mới')
            ->assertSee('Ảnh: Thư viện VIGER');
    }

    public function test_hero_frame_rejects_out_of_range_or_unknown_choices_in_vietnamese(): void
    {
        $this->actingAs(User::factory()->create());

        $width = Livewire::test(IntroPage::class)->fillForm(['banner_image_width' => 150])->call('save')
            ->assertHasFormErrors(['banner_image_width'])->errors();
        $this->assertSame('Ô "Độ rộng khung" lớn nhất là 100.', $width->first('data.banner_image_width'));

        // Ô chọn chỉ nhận đúng các lựa chọn có sẵn (lời báo tiếng Việt, không lộ mã validation.*).
        $ratio = Livewire::test(IntroPage::class)->fillForm(['banner_image_ratio' => '7/2'])->call('save')
            ->assertHasFormErrors(['banner_image_ratio'])->errors();
        $this->assertStringNotContainsString('validation.', (string) $ratio->first('data.banner_image_ratio'));
        $this->assertStringContainsString('không hợp lệ', (string) $ratio->first('data.banner_image_ratio'));

        $this->assertSame('78', setting('banner_image_width'));

        // Giá trị lạ lọt vào cơ sở dữ liệu cũng không làm vỡ trang: quay về mặc định an toàn.
        Setting::put('banner_image_ratio', 'x;background:url(evil)', 'intro');
        Setting::put('banner_image_width', '9999', 'intro');
        $this->get(route('home'))->assertOk()
            ->assertSee('--frame-w:100%;--frame-ratio:auto', false)
            ->assertDontSee('evil');
    }

    public function test_block_image_width_is_saved_and_limited(): void
    {
        $this->actingAs(User::factory()->create());
        $block = fn (int $width) => ['x' => ['type' => 'text_image', 'data' => [
            'block_id' => null, 'enabled' => true, 'title' => 'Ảnh nhỏ', 'image' => 'img/holland/john-holland.jpg', 'image_width' => $width, 'image_caption' => 'Chú thích ảnh',
        ]]];

        $errors = Livewire::test(IntroPage::class)->set('blocksData.blocks', $block(10))->call('saveBlocks')
            ->assertHasErrors(['blocksData.blocks'])->errors();
        $this->assertSame('Khối "Ảnh nhỏ": độ rộng ảnh nhỏ nhất là 20%.', $errors->first('blocksData.blocks'));

        Livewire::test(IntroPage::class)->set('blocksData.blocks', $block(40))->call('saveBlocks')->assertHasNoErrors();
        $this->get(route('home'))->assertSee('--img-w:40%', false)->assertSee('Chú thích ảnh');
    }

    public function test_upgrade_on_a_running_server_swaps_untouched_old_blocks_and_keeps_admin_changes(): void
    {
        // Máy chủ chạy bản cũ: 3 khối mẫu đang tắt, một khối admin tự thêm, ảnh banner trống, màu chữ admin đã đổi.
        $custom = ['id' => 'tuthem1', 'type' => 'testimonials', 'enabled' => true, 'data' => ['title' => 'Phụ huynh nói gì', 'items' => []]];
        $oldFaq = ['id' => 'faq01', 'type' => 'faq', 'enabled' => true, 'data' => ['title' => 'Hỏi đáp của admin', 'items' => []]];
        $legacy = [
            ['id' => 'steps01', 'type' => 'steps', 'enabled' => false, 'data' => ['title' => 'Cách làm bài', 'items' => []]],
            ['id' => 'groups01', 'type' => 'groups', 'enabled' => false, 'data' => ['title' => 'Phương pháp Holland là gì?', 'intro' => '']],
            $oldFaq, $custom,
        ];
        Setting::put(IntroBlocks::SETTING_KEY, (string) json_encode($legacy), 'intro');
        Setting::put('banner_image', '', 'intro');
        Setting::put('text_color', '#222222', 'general');
        Setting::put('intro_eyebrow', 'Trắc nghiệm Holland · RIASEC', 'intro');
        Setting::query()->where('key', 'landing_page_version')->delete();
        Setting::flushCache();

        SettingSeeder::upgradeLandingPage();
        Setting::flushCache();

        $ids = array_column(IntroBlocks::all(), 'id');
        $this->assertSame(['about01', 'riasec01', 'quiz01', 'steps02', 'faq02', 'cta01', 'faq01', 'tuthem1'], $ids,
            'Khối mẫu cũ đang tắt được thay; khối cũ admin đã bật và khối admin tự thêm được giữ, xếp sau');
        $this->assertSame(SettingSeeder::PORTRAIT, setting('banner_image'));
        $this->assertSame('#222222', setting('text_color'), 'Màu admin đã đổi thì giữ nguyên');
        $this->assertSame('Trắc nghiệm hướng nghiệp Holland', setting('intro_eyebrow'));

        // Chỉ chạy một lần: admin xóa bớt khối sau đó, chạy seeder lại không thêm lại.
        IntroBlocks::save([IntroBlocks::find('about01')], 'Admin chỉ giữ một khối');
        $this->seed(SettingSeeder::class);
        Setting::flushCache();
        $this->assertSame(['about01'], array_column(IntroBlocks::all(), 'id'));
    }
}
