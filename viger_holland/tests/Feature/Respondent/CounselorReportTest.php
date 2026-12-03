<?php

namespace Tests\Feature\Respondent;

use App\Models\AdminActivity;
use App\Models\User;
use App\Modules\Assessment\Models\TestSession;
use App\Modules\Assessment\Services\AssessmentService;
use App\Modules\CrmSync\Filament\Pages\CrmConnection;
use App\Modules\CrmSync\Services\LeadPayload;
use App\Modules\Respondent\Filament\Pages\InternalReportPage;
use App\Modules\Respondent\Services\ReportAccessService;
use App\Modules\Respondent\Services\ReportForm;
use App\Modules\Respondent\Support\CounselorLink;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Báo cáo tư vấn 3 tầng (Vân chọn theo demo 03/12/2026): mở từ CRM bằng link có chữ ký, không cần đăng nhập Holland,
 * không có dữ liệu cá nhân; thu hồi được; số liệu so với khách khác khi đủ bài làm.
 */
class CounselorReportTest extends TestCase
{
    use RefreshDatabase;

    private const HS01 = [
        'I' => [5, 5, 5, 5, 4, 4], 'S' => [5, 5, 4, 4, 4, 4], 'A' => [5, 4, 4, 4, 4, 4],
        'R' => [4, 4, 3, 3, 3, 3], 'C' => [4, 3, 3, 3, 3, 3], 'E' => [3, 3, 2, 2, 2, 2],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_signed_link_opens_the_three_layers_without_login_or_personal_data(): void
    {
        $session = $this->customer();
        $url = CounselorLink::url($session);

        $this->get($url)->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSeeInOrder(['Đọc trong 30 giây', 'Mã đầy đủ', 'ISA', 'Khách thiên về nhóm Nghiên cứu – Khám phá',
                'Độ tin cậy bài làm', 'Độ rõ nét sở thích', 'Độ nhất quán', 'So với lần trước',
                'Dùng khi tư vấn', 'Khách thích nhóm nào nhất?', 'Điểm 6 nhóm so với khách khác', '4,67', 'Ngành gợi ý', 'Tâm lý học',
                'Điểm cần hỏi thêm', 'Không nên gợi ý', 'Dữ liệu chi tiết', 'Khách có trả lời nghiêm túc không?', '36 câu khách đã trả lời', 'Thuật ngữ'])
            ->assertDontSee('Nguyễn Minh Anh')->assertDontSee('minhanh@gmail.com')->assertDontSee('0912345678')->assertDontSee('2009');

        $this->assertTrue(AdminActivity::where('description', 'like', 'Mở báo cáo tư vấn mã%(link từ CRM)')->exists());

        $this->get(str_replace('signature=', 'signature=0', $url))->assertNotFound();
        $this->get(route('counselor.report', ['ma' => $session->uuid, 'v' => 1]))->assertNotFound();
        $unverified = app(AssessmentService::class)->start(null, null);
        $this->get(CounselorLink::url($unverified))->assertNotFound();
    }

    public function test_admin_revokes_every_link_and_new_links_work(): void
    {
        $session = $this->customer();
        $old = CounselorLink::url($session);

        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]));
        Livewire::test(CrmConnection::class)->callAction('revokeCounselorLinks')->assertNotified('Đã thu hồi mọi link báo cáo tư vấn');

        $this->get($old)->assertNotFound();
        $this->get(CounselorLink::url($session))->assertOk();
    }

    public function test_crm_receives_the_signed_link_and_internal_report_offers_it(): void
    {
        $session = $this->customer();

        $payload = app(LeadPayload::class)->build($session, (string) Str::uuid());
        $this->assertStringContainsString('/bao-cao-tu-van/'.$session->uuid, $payload['quiz']['view_url']);
        $this->assertStringContainsString('signature=', $payload['quiz']['view_url']);

        $this->actingAs(User::factory()->create(['role' => User::ROLE_COUNSELOR]));
        Livewire::withQueryParams(['ma' => $session->uuid])->test(InternalReportPage::class)
            ->assertActionVisible('counselor');
    }

    public function test_comparison_with_other_customers_appears_when_there_is_enough_data(): void
    {
        $session = $this->customer();
        $this->get(CounselorLink::url($session))->assertSee('chưa đủ dữ liệu');

        Cache::put('holland.population', [
            'n' => 40,
            'groups' => array_fill_keys(str_split('RIASEC'), array_merge(array_fill(0, 30, 3.0), array_fill(0, 10, 4.9))),
            'codes' => ['IS' => 10, 'RA' => 30],
        ], now()->addHour());

        $this->get(CounselorLink::url($session))->assertSee('cao hơn 75% khách')->assertSee('25%');
    }

    private function customer(): TestSession
    {
        $service = app(AssessmentService::class);
        $session = $service->start(null, null);
        $next = array_map(fn () => 0, self::HS01);
        $answers = [];
        foreach ($session->sessionQuestions()->get() as $item) {
            $answers[$item->question_id] = ['value' => self::HS01[$item->group][$next[$item->group]++], 'ms' => 4000];
        }
        $session = $service->finish($session, $answers);
        app(ReportForm::class)->save($session, ['ho_ten' => 'Nguyễn Minh Anh', 'ngay_sinh' => '2009-03-15', 'email' => 'minhanh@gmail.com', 'sdt_phu_huynh' => '0912345678', 'doi_tuong' => 'HS']);
        app(ReportAccessService::class)->complete($session, null);

        return $session->fresh();
    }
}
