<?php

namespace Tests\Feature\Respondent;

use App\Models\Setting;
use App\Models\User;
use App\Modules\Assessment\Models\Major;
use App\Modules\Assessment\Models\Occupation;
use App\Modules\Assessment\Models\TestSession;
use App\Modules\Assessment\Services\AssessmentService;
use App\Modules\Assessment\Support\CustomerReport;
use App\Modules\Assessment\Support\ReportLayout;
use App\Modules\Content\Filament\Pages\ReportLayoutPage;
use App\Modules\Respondent\Mail\OtpCodeMail;
use App\Modules\Respondent\Mail\ReportMail;
use App\Modules\Respondent\Support\InternalReport;
use App\Modules\Schools\Models\SchoolProgram;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Báo cáo khách thiết kế mới (03/12/2026): giới thiệu Holland của Thầy + sơ đồ 6 nhóm trước kết quả, tên dài 6 nhóm chỉ trong
 * báo cáo, Đọc thêm lọc theo mã, Tải PDF (bản in), Gửi email (đúng email đã xác nhận, giới hạn số lần), admin "Mẫu báo cáo khách hàng"
 * đổi thứ tự / ẩn / đổi tiêu đề các phần, giới hạn số chữ, xem trước; mở báo cáo không tốn nhiều truy vấn.
 */
class ReportLayoutTest extends TestCase
{
    use RefreshDatabase;

    private const HS01 = [
        'I' => [5, 5, 5, 5, 4, 4], 'S' => [5, 5, 4, 4, 4, 4], 'A' => [5, 4, 4, 4, 4, 4],
        'R' => [4, 4, 3, 3, 3, 3], 'C' => [4, 3, 3, 3, 3, 3], 'E' => [3, 3, 2, 2, 2, 2],
    ];

    private const FORM = [
        'ho_ten' => 'Nguyễn Minh Anh', 'ngay_sinh' => '2009-03-15', 'email' => 'minhanh@gmail.com',
        'sdt_phu_huynh' => '0912345678', 'doi_tuong' => 'HS',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
        Mail::fake();
    }

    public function test_report_starts_with_the_holland_introduction_and_diagram_then_the_result(): void
    {
        [$session, $page] = $this->unlockedReport();

        $page->assertSee('css/bao-cao.css', false);
        $page->assertSeeInOrder([
            'Báo cáo kết quả trắc nghiệm Holland', 'Mã Holland của bạn', 'IS', 'Nghiên cứu – Khám phá và Xã hội – Hỗ trợ con người', 'Ngày làm bài', // trang bìa, không họ tên
            'Trước khi đọc kết quả', 'Hiểu về kết quả trắc nghiệm Holland Code',
            'Trắc nghiệm Holland Code được xây dựng dựa trên lý thuyết lựa chọn nghề nghiệp của nhà tâm lý học người Mỹ John L. Holland.',
            'Holland phân chia sở thích nghề nghiệp thành sáu nhóm cơ bản',
            'Thực hành – Kỹ thuật', 'Tổ chức – Quy trình', // sơ đồ chèn sau đoạn thứ 2
            'Thông qua bảng trắc nghiệm 36 câu hỏi',
            'Hiểu bản thân', 'Khám phá nghề nghiệp', 'Lựa chọn ngành học', 'Kiến tạo tương lai',
            'Nghiên cứu – Khám phá và Xã hội – Hỗ trợ con người', 'Làm bài ngày',
            '01', 'Nhóm sở thích của bạn', '02', 'Mức độ quan tâm theo 6 nhóm', '03', 'Ngành học tại Đức phù hợp với bạn',
            'Bước tiếp theo', 'Tải PDF', 'Gửi báo cáo vào email',
        ], false);
        $page->assertDontSee('Nguyễn Minh Anh')->assertDontSee(strtoupper(substr(str_replace('-', '', $session->uuid), 0, 8)))
            ->assertDontSee('4,67')->assertDontSee('%</');

        // Bản in: đầu trang có logo + liên hệ; nút bấm chỉ hiện trên web.
        $page->assertSee('class="rp-brand"', false)->assertSee('0819 949 968')->assertSee('rp-web-only', false);
    }

    public function test_admin_reorders_hides_and_renames_sections_and_numbers_follow(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_STAFF]));
        $component = Livewire::test(ReportLayoutPage::class);
        $rows = $component->get('data.report_sections');
        $byKey = collect($rows)->mapWithKeys(fn ($row, $uuid) => [$row['key'] => $uuid]);

        $rows[$byKey['intro']]['enabled'] = false;
        $rows[$byKey['scale']]['title'] = 'Bạn quan tâm nhóm nào?';
        $rows[$byKey['schools']]['enabled'] = false;
        $order = [$byKey['majors'], $byKey['schools'], $byKey['groups'], $byKey['scale'], $byKey['reads'], $byKey['next'], $byKey['save'], $byKey['notes'], $byKey['intro']];
        $reordered = [];
        foreach ($order as $uuid) {
            $reordered[$uuid] = $rows[$uuid];
        }

        $component->set('data.report_sections', $reordered)->call('save')->assertHasNoFormErrors();

        $this->unlockedReport()[1]
            ->assertDontSee('Hiểu về kết quả trắc nghiệm Holland Code')
            ->assertSeeInOrder(['01', 'Ngành học tại Đức phù hợp với bạn', '02', 'Nhóm sở thích của bạn', '03', 'Bạn quan tâm nhóm nào?'], false);
    }

    public function test_read_more_links_follow_the_customer_code_and_bad_links_are_refused(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_STAFF]));

        Livewire::test(ReportLayoutPage::class)
            ->set('data.report_links', ['a' => ['title' => 'Sai link', 'url' => 'ab c', 'tag' => '', 'codes' => '', 'desc' => '']])
            ->call('save')->assertHasFormErrors(['report_links']);

        Livewire::test(ReportLayoutPage::class)->set('data.report_links', [
            'a' => ['title' => 'Trắc nghiệm Holland là gì?', 'url' => 'viger.edu.vn/tin-tuc/holland', 'tag' => 'Tìm hiểu', 'codes' => '', 'desc' => 'Cách đọc mã.'],
            'b' => ['title' => 'Ngành Tâm lý học ở Đức', 'url' => 'https://viger.edu.vn/nganh/tam-ly', 'tag' => '', 'codes' => 'is', 'desc' => ''],
            'c' => ['title' => 'Ngành Kỹ thuật cơ khí', 'url' => 'https://viger.edu.vn/nganh/co-khi', 'tag' => '', 'codes' => 'R', 'desc' => ''],
        ])->call('save')->assertHasNoFormErrors();

        $this->assertStringContainsString('"codes":"IS"', (string) setting('report_links'));
        $this->unlockedReport()[1]
            ->assertSeeInOrder(['05', 'Đọc thêm', 'Trắc nghiệm Holland là gì?', 'Ngành Tâm lý học ở Đức'], false)
            ->assertSee('https://viger.edu.vn/tin-tuc/holland', false)
            ->assertDontSee('Ngành Kỹ thuật cơ khí');
    }

    public function test_email_goes_only_to_the_verified_address_needs_the_tab_key_and_is_limited(): void
    {
        [$session, $page] = $this->unlockedReport();
        $key = $this->key($page->getContent());

        $this->postJson(route('report.email'), ['key' => 'sai'])->assertNotFound();

        $this->postJson(route('report.email'), ['key' => $key])->assertOk()->assertJsonPath('message', fn (string $m) => str_contains($m, 'm*******h@gmail.com') || str_contains($m, '@gmail.com'));
        Mail::assertQueued(ReportMail::class, fn (ReportMail $mail) => $mail->hasTo('minhanh@gmail.com') && $mail->session->is($session));

        $this->postJson(route('report.email'), ['key' => $key])->assertOk();
        $this->postJson(route('report.email'), ['key' => $key])->assertOk();
        $this->postJson(route('report.email'), ['key' => $key])->assertStatus(429)->assertJsonPath('message', fn (string $m) => str_contains($m, 'nhiều lần'));
        Mail::assertQueued(ReportMail::class, 3);

        $rendered = (new ReportMail($session))->render();
        $this->assertStringContainsString('Nghiên cứu – Khám phá và Xã hội – Hỗ trợ con người', $rendered);
        $this->assertStringContainsString('Tâm lý học', $rendered);
        $this->assertStringNotContainsString('Nguyễn Minh Anh', $rendered);
        $this->assertStringNotContainsString(route('report.show'), $rendered, 'Không có link mở báo cáo');
        $this->assertSame('Kết quả trắc nghiệm Holland của bạn: IS – Nghiên cứu – Khám phá, Xã hội – Hỗ trợ con người', (new ReportMail($session))->envelope()->subject);
        $this->assertDatabaseHas('tracking_events', ['test_session_id' => $session->id, 'type' => 'report_emailed']);
    }

    public function test_reloading_the_tab_returns_the_report_with_few_queries(): void
    {
        [, $page] = $this->unlockedReport();
        $key = $this->key($page->getContent());

        DB::enableQueryLog();
        $this->post(route('report.view'), ['key' => $key])->assertOk()->assertSee('Hiểu về kết quả trắc nghiệm Holland Code');
        $this->assertLessThan(30, count(DB::getQueryLog()), 'Mở lại báo cáo không được tốn nhiều truy vấn');
        DB::disableQueryLog();

        $this->assertStringContainsString('holland_report_key', (string) file_get_contents(public_path('js/khach.js')), 'Thẻ giữ chìa khóa xem khi tải lại');
    }

    public function test_texts_are_length_limited_and_previewed_before_saving(): void
    {
        $this->unlockedReport();
        $this->actingAs(User::factory()->create(['role' => User::ROLE_STAFF]));

        Livewire::test(ReportLayoutPage::class)->fillForm(['report_intro_kicker' => str_repeat('a', 61)])->call('save')
            ->assertHasFormErrors(['report_intro_kicker' => 'Ô "Dòng chữ nhỏ trên tiêu đề" tối đa 60 ký tự.']);

        $url = $this->previewUrl(Livewire::test(ReportLayoutPage::class)->fillForm(['report_intro_kicker' => 'Đọc trước khi xem kết quả'])->call('preview'));
        $this->get($url)->assertOk()->assertSee('Đọc trước khi xem kết quả')->assertSee('Nghiên cứu – Khám phá');
        $this->assertSame('Trước khi đọc kết quả', setting('report_intro_kicker'), 'Xem trước không lưu');

        $this->actingAs(User::factory()->create(['role' => User::ROLE_COUNSELOR]));
        $this->get(ReportLayoutPage::getUrl())->assertNotFound();
    }

    public function test_group_names_are_long_only_in_the_report(): void
    {
        Setting::put('report_group_I_name', 'Khám phá – Nghiên cứu', 'report');
        $this->unlockedReport()[1]->assertSee('Khám phá – Nghiên cứu');
        $this->get(route('test.result'))->assertDontSee('Khám phá – Nghiên cứu')->assertDontSee('Nghiên cứu – Khám phá');
    }

    /**
     * Làm bài HS01, điền form, nhập đúng mã; trả về [lượt làm bài, HTML trang báo cáo lần đầu].
     *
     * @return array{0: TestSession, 1: TestResponse}
     */
    public function test_majors_say_reference_only_and_list_a_few_verified_schools_on_web_and_email(): void
    {
        Setting::put('report_schools_per_major', '3', 'report'); // mặc định 0 từ 08/12/2026 (trường gộp ở phần riêng)
        [$session, $page] = $this->unlockedReport();
        $majors = CustomerReport::make($session)['majors'];
        $withSchools = collect($majors)->first(fn (array $m) => $m['schools'] !== []);
        $this->assertNotNull($withSchools, 'Có ít nhất một ngành gợi ý có trường đã kiểm tra');
        $this->assertLessThanOrEqual(3, count($withSchools['schools']));

        $note = (string) setting('report_majors_note');
        $this->assertStringContainsString('chỉ mang tính chất tham khảo', $note);
        $page->assertSee($note)->assertSee('Vài trường tham khảo')->assertSee($withSchools['schools'][0]);

        $mail = (new ReportMail($session))->render();
        $this->assertStringContainsString(e($note), $mail);
        $this->assertStringContainsString('Vài trường tham khảo', $mail);
        $this->assertStringContainsString(e(ReportLayout::noteParagraphs()[0]), $mail, 'Chú thích cuối luôn có trong email');

        // Trường chưa kiểm tra link không hiện cho khách; số trường = 0 thì ẩn hẳn.
        $major = Major::query()->where('name_vi', $withSchools['name_vi'])->firstOrFail();
        SchoolProgram::query()->where('major_id', $major->id)->update(['is_verified' => false]);
        $this->assertSame([], collect(CustomerReport::make($session)['majors'])->firstWhere('name_vi', $withSchools['name_vi'])['schools']);

        Setting::put('report_schools_per_major', '0', 'report');
        $this->assertTrue(collect(CustomerReport::make($session)['majors'])->every(fn (array $m) => $m['schools'] === []));
    }

    public function test_suggested_schools_section_groups_majors_by_school_with_official_links_on_web_and_email(): void
    {
        [$session, $page] = $this->unlockedReport();
        $report = CustomerReport::make($session);
        $schools = $report['schools'];
        $majorNames = array_column($report['majors'], 'name_vi');

        $this->assertNotEmpty($schools);
        $this->assertLessThanOrEqual(6, count($schools));
        foreach ($schools as $school) {
            $this->assertNotEmpty($school['majors']);
            $this->assertEmpty(array_diff($school['majors'], $majorNames), 'Chỉ ngành có trong phần ngành của khách');
            $this->assertTrue($school['url'] === null || str_starts_with($school['url'], 'http'));
        }
        $counts = array_map(fn (array $s) => count($s['majors']), $schools);
        $sorted = $counts;
        rsort($sorted);
        $this->assertSame($sorted, $counts, 'Trường có nhiều ngành phù hợp xếp trước');

        // Phần 04 nằm ngay sau phần ngành; mặc định không lặp danh sách trường dưới mỗi ngành.
        $page->assertSeeInOrder(['03', 'Ngành học tại Đức phù hợp với bạn', '04', 'Các trường đại học gợi ý phù hợp', $schools[0]['name'], 'Ngành phù hợp', '05', 'Bước tiếp theo'], false)
            ->assertDontSee('Vài trường tham khảo')
            ->assertSee((string) setting('report_schools_note'));
        $mail = (new ReportMail($session))->render();
        $this->assertStringContainsString('Các trường đại học gợi ý phù hợp', $mail);
        $this->assertStringContainsString(e($schools[0]['name']), $mail);

        // Trường chưa kiểm tra link hoặc bị ẩn không hiện; số trường = 0 thì ẩn cả phần.
        SchoolProgram::query()->update(['is_verified' => false]);
        $this->assertSame([], CustomerReport::make($session)['schools']);
        SchoolProgram::query()->update(['is_verified' => true]);
        Setting::put('report_schools_max', '2', 'report');
        $this->assertCount(2, CustomerReport::make($session)['schools']);
        Setting::put('report_schools_max', '0', 'report');
        $this->assertSame([], CustomerReport::make($session)['schools']);
        $this->post(route('report.view'), ['key' => $this->key($page->getContent())])->assertOk()
            ->assertDontSee('Các trường đại học gợi ý phù hợp')->assertSeeInOrder(['03', 'Ngành học tại Đức phù hợp với bạn', '04', 'Bước tiếp theo'], false); // không nhảy số
    }

    public function test_new_section_goes_right_after_its_neighbour_when_admin_saved_the_order_earlier(): void
    {
        $old = collect(['intro', 'groups', 'scale', 'majors', 'reads', 'next', 'save', 'notes'])
            ->map(fn (string $key) => ['key' => $key, 'enabled' => true, 'title' => ''])->all();
        Setting::put('report_sections', json_encode($old), 'report');

        $this->assertSame(['intro', 'groups', 'scale', 'majors', 'schools', 'reads', 'next', 'save', 'notes'],
            array_column(ReportLayout::sections(), 'key'));
    }

    public function test_report_ends_with_the_reference_note_of_the_teacher_on_web_and_email(): void
    {
        [$session, $page] = $this->unlockedReport();
        $paragraphs = ReportLayout::noteParagraphs();

        $this->assertSame(SettingSeeder::REPORT_NOTE, setting('report_note'));
        $this->assertCount(3, $paragraphs, 'Chú thích của Thầy có 3 đoạn');
        $this->assertStringStartsWith('Kết quả Holland giúp bạn có cái nhìn ban đầu', $paragraphs[0]);
        $this->assertStringStartsWith('Đừng ngần ngại liên hệ VIGER EDU', $paragraphs[2]);
        $page->assertSeeInOrder(array_map(fn (string $p) => '<p>'.e($p).'</p>', $paragraphs), false);
        $mail = (new ReportMail($session))->render();
        foreach ($paragraphs as $paragraph) {
            $this->assertStringContainsString(e($paragraph), $mail);
        }
    }

    public function test_jobs_show_typical_work_on_web_and_email_and_admin_can_edit_it(): void
    {
        [$session, $page] = $this->unlockedReport();
        $jobs = collect(CustomerReport::make($session)['majors'])->flatMap(fn (array $m) => $m['jobs']);
        $job = $jobs->first(fn (array $j) => $j['tasks'] !== null);
        $this->assertNotNull($job, 'Nghề trong báo cáo có công việc điển hình');
        $page->assertSee($job['name'])->assertSee($job['tasks']);
        $this->assertStringContainsString(e($job['tasks']), (new ReportMail($session))->render());
        $this->assertSame(0, Occupation::query()->whereNull('tasks')->count(), 'Cả 51 nghề đều có công việc điển hình');

        $occupation = Occupation::query()->where('tasks', $job['tasks'])->firstOrFail();
        $occupation->update(['tasks' => 'Việc admin vừa sửa']);
        $this->assertTrue(collect(CustomerReport::make($session)['majors'])->flatMap(fn (array $m) => $m['jobs'])->contains('tasks', 'Việc admin vừa sửa'));

        // API cho chatbot giữ nguyên: occupations vẫn là danh sách tên.
        $this->assertContains($job['name'], collect(CustomerReport::make($session)['majors'])->flatMap(fn (array $m) => $m['occupations'])->all());
    }

    public function test_server_installed_earlier_gets_the_new_note_unless_admin_changed_it(): void
    {
        Setting::put('report_note', 'Lưu ý: Kết quả mang tính tham khảo. Holland đo sở thích, không đo năng lực và không bảo đảm khả năng trúng tuyển.', 'texts');
        Setting::put('report_schools_per_major', '3', 'report');
        $this->seed(SettingSeeder::class);
        Setting::flushCache();
        $this->assertSame(SettingSeeder::REPORT_NOTE, setting('report_note'));
        $this->assertSame('0', setting('report_schools_per_major'));

        Setting::put('report_note', 'Kết quả trắc nghiệm Holland mang tính chất tham khảo và định hướng ban đầu dựa trên sở thích cá nhân. Để hiểu rõ hơn về mức độ phù hợp của các ngành học, cũng như lựa chọn chương trình và lộ trình du học Đức phù hợp với năng lực, mục tiêu và điều kiện của bản thân, bạn nên trao đổi trực tiếp với đội ngũ tư vấn viên VIGER EDU.', 'texts');
        $this->seed(SettingSeeder::class);
        Setting::flushCache();
        $this->assertSame(SettingSeeder::REPORT_NOTE, setting('report_note'), 'Câu Thầy gửi trước cũng được thay');

        Setting::put('report_note', 'Câu admin tự viết.', 'texts');
        Setting::put('report_schools_per_major', '2', 'report');
        $this->seed(SettingSeeder::class);
        Setting::flushCache();
        $this->assertSame('Câu admin tự viết.', setting('report_note'));
        $this->assertSame('2', setting('report_schools_per_major'));
    }

    public function test_counselor_report_lists_up_to_the_admin_number_of_schools_with_unchecked_marked(): void
    {
        [$session] = $this->unlockedReport();
        $rows = collect(InternalReport::make($session)['majors'])->filter(fn (array $m) => $m['schools_total'] > 0);
        $this->assertNotEmpty($rows);
        $this->assertTrue($rows->every(fn (array $m) => count($m['schools']) <= 8));

        Setting::put('counsel_schools_per_major', '2', 'report');
        $this->assertTrue(collect(InternalReport::make($session)['majors'])->every(fn (array $m) => count($m['schools']) <= 2));

        $major = Major::query()->where('name_vi', $rows->first()['name_vi'])->firstOrFail();
        SchoolProgram::query()->where('major_id', $major->id)->update(['is_verified' => false]);
        $first = collect(InternalReport::make($session)['majors'])->firstWhere('name_vi', $rows->first()['name_vi']);
        $this->assertStringEndsWith('(chưa kiểm tra)', $first['schools'][0]);
    }

    public function test_short_result_page_says_it_is_for_reference_only(): void
    {
        $service = app(AssessmentService::class);
        $session = $service->start(null, null);
        $next = array_map(fn () => 0, self::HS01);
        $answers = [];
        foreach ($session->sessionQuestions()->get() as $item) {
            $answers[$item->question_id] = ['value' => self::HS01[$item->group][$next[$item->group]++], 'ms' => 4000];
        }
        $service->finish($session, $answers);
        $this->withSession(['holland.test' => $session->uuid]);

        $this->get(route('test.result'))->assertOk()->assertSee((string) setting('result_note'));
        Setting::put('result_note', '', 'texts');
        $this->get(route('test.result'))->assertOk()->assertDontSee('chỉ mang tính chất tham khảo');
    }

    private function unlockedReport(): array
    {
        $service = app(AssessmentService::class);
        $session = $service->start(null, null);
        $next = array_map(fn () => 0, self::HS01);
        $answers = [];
        foreach ($session->sessionQuestions()->get() as $item) {
            $answers[$item->question_id] = ['value' => self::HS01[$item->group][$next[$item->group]++], 'ms' => 4000];
        }
        $session = $service->finish($session, $answers);
        $this->withSession(['holland.test' => $session->uuid]);
        $this->post(route('report.submit'), self::FORM);
        $code = Mail::sent(OtpCodeMail::class)->last()->code;
        $this->post(route('report.verify'), ['code' => $code])->assertRedirect(route('report.show'));

        return [$session->fresh(), $this->get(route('report.show'))->assertOk()];
    }

    private function key(string $html): string
    {
        $this->assertMatchesRegularExpression('/data-key="([A-Za-z0-9]+)"/', $html);
        preg_match('/data-key="([A-Za-z0-9]+)"/', $html, $match);

        return $match[1];
    }

    private function previewUrl(Testable $component): string
    {
        $script = collect($component->effects['xjs'] ?? [])
            ->map(fn ($item) => is_array($item) ? ($item['expression'] ?? '') : (string) $item)
            ->first(fn (string $expression) => str_starts_with($expression, 'window.open('));
        $this->assertNotNull($script);
        preg_match('#^window\.open\(("[^"]+")#', $script, $match);

        return json_decode($match[1]);
    }
}
