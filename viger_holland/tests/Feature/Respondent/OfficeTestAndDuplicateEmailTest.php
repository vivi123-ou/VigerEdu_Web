<?php

namespace Tests\Feature\Respondent;

use App\Models\User;
use App\Modules\Assessment\Models\TestSession;
use App\Modules\CrmSync\Models\CrmOutbox;
use App\Modules\Respondent\Mail\OtpCodeMail;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Thầy yêu cầu 04/12/2026:
 * – khách tự làm không bị giới hạn số lần; email đã có báo cáo thì báo cho khách biết (sau khi nhập đúng mã);
 * – "Làm bài tại văn phòng": nhân viên mở bài cho khách đến trực tiếp, không giới hạn, không cần mã email,
 *   gửi CRM kèm dấu is_test để quản trị viên CRM xóa hoặc giữ làm khách thật.
 */
class OfficeTestAndDuplicateEmailTest extends TestCase
{
    use RefreshDatabase;

    private const FORM = [
        'ho_ten' => 'Nguyễn Minh Anh', 'ngay_sinh' => '2009-03-15', 'email' => 'minhanh@gmail.com',
        'sdt_phu_huynh' => '0912345678', 'doi_tuong' => 'HS',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->seed(DatabaseSeeder::class);
    }

    /** Trả lời hết các trang của lượt làm bài đang mở trên trình duyệt này. */
    private function answerAll(): TestSession
    {
        $session = TestSession::query()->latest('id')->firstOrFail();
        $pages = $session->sessionQuestions()->orderBy('display_order')->get()->chunk(6);
        foreach ($pages->values() as $index => $page) {
            $this->post(route('test.submit'), [
                'page' => $index + 1,
                'answers' => $page->mapWithKeys(fn ($item) => [$item->question_id => 4])->all(),
            ])->assertRedirect();
        }

        return $session->fresh();
    }

    /** Khách tự làm ở nhà: làm bài, điền form, nhập đúng mã. */
    private function selfTest(string $email = 'minhanh@gmail.com'): TestSession
    {
        $this->post(route('test.start'))->assertRedirect(route('test.show'));
        $session = $this->answerAll();
        $this->post(route('report.submit'), ['email' => $email] + self::FORM)->assertRedirect(route('report.code'));
        $code = Mail::sent(OtpCodeMail::class)->last()->code;
        $this->post(route('report.verify'), ['code' => $code])->assertRedirect(route('report.show'));

        return $session->fresh();
    }

    public function test_second_report_for_the_same_email_says_a_report_already_exists(): void
    {
        $first = $this->selfTest();
        $this->get(route('report.show'))->assertOk()->assertDontSee('Email này đã có báo cáo');

        $this->travel(2)->days();
        $second = $this->selfTest();
        $this->assertSame($first->respondent_id, $second->respondent_id, 'Cùng email thì gộp vào một hồ sơ');

        $this->get(route('report.show'))->assertOk()
            ->assertSee('Email này đã có báo cáo từ lần làm ngày '.$first->verified_at->timezone(config('app.timezone'))->format('d/m/Y'));

        // Trước khi nhập đúng mã thì không lộ email đã từng làm bài (form và trang nhập mã như mọi khách).
        $this->post(route('test.start'));
        $this->answerAll();
        $this->post(route('report.submit'), self::FORM)->assertRedirect(route('report.code'));
        $this->get(route('report.code'))->assertOk()->assertDontSee('đã có báo cáo');
    }

    public function test_self_tests_are_not_capped_by_count(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->selfTest();
        }

        $this->assertSame(3, TestSession::query()->whereNotNull('verified_at')->count());
        $this->assertSame(0, TestSession::query()->where('is_test', true)->count(), 'Khách tự làm không có nhãn Test');
    }

    public function test_staff_opens_an_office_test_without_email_code_and_crm_gets_the_test_flag(): void
    {
        $staff = User::factory()->create(['role' => User::ROLE_STAFF]);
        $this->actingAs($staff);

        $this->get(route('filament.admin.pages.dashboard'))->assertOk()
            ->assertSee('Mở bài làm cho khách')->assertSee(route('admin.office-test.start'), false)
            ->assertDontSee('Xem trang làm bài như khách')->assertDontSee('Làm bài tại văn phòng');
        $this->post(route('admin.office-test.start'))->assertRedirect(route('test.show'));

        $session = $this->answerAll();
        $this->assertTrue($session->is_test);
        $this->assertSame($staff->id, $session->office_user_id);
        $this->assertSame(TestSession::SOURCE_OFFICE, $session->source);

        $this->get(route('report.request'))->assertOk()->assertSee('Làm bài tại văn phòng');
        $this->post(route('report.submit'), self::FORM)->assertRedirect(route('report.show'));
        Mail::assertNotSent(OtpCodeMail::class);

        $session->refresh();
        $this->assertNotNull($session->verified_at);
        $this->assertNull($session->respondent->email_verified_at, 'Không qua mã email thì email chưa được xác nhận');
        $this->get(route('report.show'))->assertOk()->assertSee('data-report-body', false);

        $payload = CrmOutbox::query()->where('test_session_id', $session->id)->latest('id')->firstOrFail()->payload;
        $this->assertTrue($payload['is_test']);
        $this->assertFalse($payload['contact']['email_verified']);

    }

    public function test_office_mode_is_not_rate_limited_for_staff_but_customers_still_are(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_STAFF]));
        for ($i = 0; $i < 12; $i++) {
            $this->post(route('admin.office-test.start'))->assertRedirect(route('test.show'));
        }
        $this->assertSame(12, TestSession::query()->where('is_test', true)->count());

        auth()->logout();
        for ($i = 0; $i < 10; $i++) {
            $this->post(route('test.start'));
        }
        $this->post(route('test.start'))->assertStatus(429);
    }

    public function test_only_roles_with_the_permission_can_open_office_tests(): void
    {
        $counselor = User::factory()->create(['role' => User::ROLE_COUNSELOR]);
        $this->actingAs($counselor);
        $this->get(route('filament.admin.pages.dashboard'))->assertOk()
            ->assertSee('Xem trang làm bài như khách')->assertDontSee(route('admin.office-test.start'), false);
        $this->post(route('admin.office-test.start'))->assertNotFound();

        auth()->logout();
        $this->post(route('admin.office-test.start'))->assertRedirect();
        $this->assertSame(0, TestSession::query()->where('is_test', true)->count());

        // Khách tự làm, rồi một người không có quyền đăng nhập trên cùng máy: vẫn phải nhập mã như thường.
        $this->post(route('test.start'));
        $this->answerAll();
        $this->actingAs($counselor);
        $this->post(route('report.submit'), self::FORM)->assertRedirect(route('report.code'));
    }
}
