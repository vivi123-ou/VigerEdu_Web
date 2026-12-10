<?php

namespace Tests\Feature\Respondent;

use App\Models\User;
use App\Modules\Assessment\Models\TestSession;
use App\Modules\Assessment\Services\AssessmentService;
use App\Modules\Content\Filament\Pages\ReportLayoutPage;
use App\Modules\Respondent\Mail\OtpCodeMail;
use App\Modules\Respondent\Mail\ReportMail;
use App\Services\PagePreview;
use Database\Seeders\DatabaseSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Bản cho khách (web, bản in PDF, email) không lộ gì của báo cáo tư vấn; ô email có nút chèn chỗ tự điền và báo khi gõ sai;
 * admin xem trước email và gửi thử tới email của mình (không gửi cho khách).
 */
class CustomerReportPrivacyTest extends TestCase
{
    use RefreshDatabase;

    /** Điểm của khách mẫu: mã đầy đủ ISA, khách chỉ thấy IS. */
    private const ANSWERS = [
        'I' => [5, 5, 5, 5, 4, 4], 'S' => [5, 5, 4, 4, 4, 4], 'A' => [5, 4, 4, 4, 4, 4],
        'R' => [4, 4, 3, 3, 3, 3], 'C' => [4, 3, 3, 3, 3, 3], 'E' => [3, 3, 2, 2, 2, 2],
    ];

    /** Chữ chỉ có trong báo cáo tư vấn (cảnh báo độ tin cậy, phần chuẩn bị cuộc gọi, điểm số, mã 3 chữ, thông tin liên lạc). */
    private const COUNSELOR_ONLY = [
        'Cần xem lại', 'Chưa đủ tin cậy', 'Tin cậy', 'bấm nhanh', 'Bấm quá nhanh',
        'Tóm tắt hồ sơ', 'Kiểm tra trước khi tư vấn', 'Điểm cần hỏi thêm', 'Gợi ý câu mở đầu cuộc gọi', 'Câu nên hỏi',
        'Không nên gợi ý', 'Ghi chú buổi tư vấn', '36 câu học sinh đã trả lời', 'Mã đầy đủ', 'Mã thay thế', 'ISA',
        '4,67', '4,33', 'Nguyễn Minh Anh', '0912345678', 'minhanh@gmail.com',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
        Mail::fake();
    }

    public function test_customer_web_print_and_email_never_show_counselor_only_content(): void
    {
        // Khách bấm rất nhanh: báo cáo tư vấn ghi "Chưa đủ tin cậy", nhưng khách không được thấy.
        [$session, $html] = $this->unlockedReport(answerMs: 500);
        $this->assertSame('Chưa đủ tin cậy', $session->reliability);

        $email = (new ReportMail($session))->render();
        preg_match('/data-key="([A-Za-z0-9]+)"/', $html, $key);
        $reloaded = $this->post(route('report.view'), ['key' => $key[1]])->assertOk()->getContent();

        // Bản in PDF là chính trang web (in bằng trình duyệt), nên kiểm tra trang web là kiểm tra luôn bản in.
        $this->assertStringContainsString('rp-brand', $html.$reloaded, 'Trang có phần đầu trang dùng khi in');

        foreach (['web' => $this->visibleText($html), 'tải lại' => $this->visibleText($reloaded), 'email' => $this->visibleText($email)] as $where => $text) {
            $this->assertStringContainsString('IS', $text, "Bản {$where} có mã khách thấy");
            foreach (self::COUNSELOR_ONLY as $secret) {
                $this->assertStringNotContainsString($secret, $text, "Bản {$where} của khách lộ \"{$secret}\"");
            }
        }
    }

    public function test_email_boxes_have_insert_buttons_and_refuse_mistyped_placeholders(): void
    {
        [$session] = $this->unlockedReport();
        $this->actingAs(User::factory()->create(['role' => User::ROLE_STAFF]));

        $this->get(ReportLayoutPage::getUrl())->assertOk()
            ->assertSee('+ {ma}')->assertSee('+ {nhom}')->assertSee('+ {ngay_lam_bai}');

        Livewire::test(ReportLayoutPage::class)
            ->fillForm(['report_email_subject' => 'Kết quả {ma_khach}'])
            ->call('save')
            ->assertHasFormErrors(['report_email_subject'])
            ->assertSee('Chỉ dùng: {ma}, {nhom}, {ngay_lam_bai}');

        Livewire::test(ReportLayoutPage::class)
            ->fillForm(['report_email_subject' => 'Kết quả {MA}'])
            ->call('save')
            ->assertHasFormErrors(['report_email_subject'])
            ->assertSee('phải viết chữ thường, ví dụ {ma}');

        foreach (['Kết quả {ma', 'Kết quả ma}', 'Kết quả {ma} {nhom'] as $broken) {
            Livewire::test(ReportLayoutPage::class)
                ->fillForm(['report_email_subject' => $broken])
                ->call('save')
                ->assertHasFormErrors(['report_email_subject'])
                ->assertSee('bị thiếu cặp');
        }

        Livewire::test(ReportLayoutPage::class)
            ->fillForm(['report_email_subject' => 'Kết quả', 'report_email_intro' => 'Chào bạn, mã {ma} ngày {ngay_lam_bai}.'])
            ->callAction(TestAction::make('insertMa')->schemaComponent('report_email_subject', 'form'))
            ->assertSchemaStateSet(['report_email_subject' => 'Kết quả {ma}'])
            ->call('save')
            ->assertHasNoFormErrors();

        $date = $session->completed_at->timezone(config('app.timezone'))->format('d/m/Y');
        $this->assertSame('Kết quả IS', (new ReportMail($session))->envelope()->subject);
        $this->assertStringContainsString("Chào bạn, mã IS ngày {$date}.", (new ReportMail($session))->render());
    }

    public function test_admin_previews_the_email_and_sends_a_test_only_to_their_own_address(): void
    {
        $this->unlockedReport();
        $admin = User::factory()->create(['role' => User::ROLE_STAFF, 'email' => 'nhanvien@viger.test']);
        $this->actingAs($admin);

        Livewire::test(ReportLayoutPage::class)
            ->fillForm(['report_email_intro' => 'Chào bạn, đây là bản thử {ma}.'])
            ->mountAction(TestAction::make('previewEmail')->schemaComponent('nut-luu', 'content'))
            ->assertActionMounted(TestAction::make('previewEmail')->schemaComponent('nut-luu', 'content'));

        // Nội dung cửa sổ "Xem trước email": email thật của bài làm gần nhất với chữ đang gõ.
        $preview = app(PagePreview::class)->email(['report_email_intro' => 'Chào bạn, đây là bản thử {ma}.']);
        $this->assertStringContainsString('đây là bản thử IS', $preview['html']);
        $this->assertStringNotContainsString('Nguyễn Minh Anh', $preview['html']);

        Livewire::test(ReportLayoutPage::class)
            ->fillForm(['report_email_intro' => 'Chào bạn, đây là bản thử {ma}.'])
            ->callAction(TestAction::make('sendTestEmail')->schemaComponent('nut-luu', 'content'))
            ->assertNotified();

        Mail::assertSent(Mailable::class, fn (Mailable $mail) => $mail->hasTo('nhanvien@viger.test')
            && str_starts_with((string) $mail->subject, '[Gửi thử] ')
            && str_contains($mail->render(), 'đây là bản thử IS'));
        Mail::assertNotSent(Mailable::class, fn (Mailable $mail) => $mail::class === Mailable::class && $mail->hasTo('minhanh@gmail.com'));
        $this->assertSame('Chào bạn, cảm ơn bạn đã làm trắc nghiệm Holland cùng VIGER EDU. Đây là kết quả của bạn:',
            setting('report_email_intro'), 'Xem trước và gửi thử không lưu chữ đang gõ');
    }

    /**
     * Khách làm bài, điền form, nhập đúng mã → mở báo cáo trên web.
     *
     * @return array{0: TestSession, 1: string}
     */
    private function unlockedReport(int $answerMs = 4000): array
    {
        $service = app(AssessmentService::class);
        $session = $service->start(null, null);
        $next = array_map(fn () => 0, self::ANSWERS);
        $answers = [];
        foreach ($session->sessionQuestions()->get() as $item) {
            $answers[$item->question_id] = ['value' => self::ANSWERS[$item->group][$next[$item->group]++], 'ms' => $answerMs];
        }
        $session = $service->finish($session, $answers);
        $this->withSession(['holland.test' => $session->uuid]);
        $this->post(route('report.submit'), [
            'ho_ten' => 'Nguyễn Minh Anh', 'ngay_sinh' => '2009-03-15', 'email' => 'minhanh@gmail.com',
            'sdt_phu_huynh' => '0912345678', 'doi_tuong' => 'HS',
        ]);
        $this->post(route('report.verify'), ['code' => Mail::sent(OtpCodeMail::class)->last()->code])->assertRedirect(route('report.show'));

        return [$session->fresh(), $this->get(route('report.show'))->assertOk()->getContent()];
    }

    /**
     * Chữ người đọc thấy (bỏ thẻ HTML, script, style), để không bắt nhầm tên lớp CSS.
     */
    private function visibleText(string $html): string
    {
        $html = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', ' ', $html);

        return html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}
