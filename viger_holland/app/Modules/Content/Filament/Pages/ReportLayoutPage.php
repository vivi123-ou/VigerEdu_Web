<?php

namespace App\Modules\Content\Filament\Pages;

use App\Filament\Pages\ContentSettingsPage;
use App\Modules\Respondent\Http\Controllers\ReportController;
use App\Services\PagePreview;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Icons\Heroicon;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\HtmlString;
use Throwable;

/**
 * Làm gì:   Trang "Mẫu báo cáo khách hàng": mọi chữ của báo cáo kết quả xếp đúng thứ tự khách đọc – thứ tự, tên, bật/tắt từng phần;
 *           đoạn giới thiệu Holland (mặc định của Thầy) và sơ đồ 6 nhóm; tên dài 6 nhóm chỉ dùng trong báo cáo; Đọc thêm
 *           (link bài viết, lọc theo mã); Bước tiếp theo; Tải PDF, Gửi email; email gửi báo cáo; lưu ý cuối.
 *           Có giới hạn số chữ để không vỡ trang PDF, "Xem trước" với một bài làm thật gần nhất, lịch sử và quay lại bản cũ.
 *           "Xem trước email" hiện email đúng như khách nhận; "Gửi thử email" gửi bản đó tới email tài khoản của người đang sửa
 *           (không gửi cho khách). Cả hai dùng chữ đang gõ, chưa cần lưu.
 *           Ô khai báo ở config/admin_content.php (khóa 'report_layout').
 * Ai gọi:   Filament (/admin/bao-cao-khach). Quyền: content.manage.
 * Dữ liệu:  settings (nhóm report); lịch sử ở admin_activities (settings.report_layout).
 */
class ReportLayoutPage extends ContentSettingsPage
{
    protected static ?string $slug = 'bao-cao-khach';

    protected static string $menuKey = 'report-layout';

    protected static string $contentKey = 'report_layout';

    /** Mỗi người tối đa bấy nhiêu email gửi thử trong 10 phút. */
    private const TEST_EMAILS_PER_10_MINUTES = 5;

    protected function extraButtons(): array
    {
        return [
            Action::make('previewEmail')->label('Xem trước email')->color('gray')
                ->icon(Heroicon::OutlinedEnvelopeOpen)
                ->tooltip('Xem email gửi báo cáo đúng như khách nhận, với nội dung đang gõ')
                ->modalHeading('Xem trước email gửi báo cáo')
                ->modalDescription(fn () => 'Dùng bài làm đã xác nhận gần nhất và chữ đang gõ (chưa lưu). Email chỉ có nội dung bản dành cho khách, '
                    .'không có ghi chú hay đánh giá nội bộ của tư vấn viên. '.$this->testEmailNote())
                ->modalWidth('6xl')
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Đóng')
                ->authorize(fn () => static::canAccess())
                ->modalContent(fn () => $this->emailPreviewHtml())
                ->extraModalFooterActions([$this->sendTestAction('sendTestFromPreview', confirm: false)]),
            $this->sendTestAction('sendTestEmail', confirm: true),
        ];
    }

    /**
     * Nút "Gửi thử tới email của tôi": ở thanh nút (hỏi lại trước khi gửi) và trong cửa sổ "Xem trước email" (đã xem rồi nên gửi luôn).
     * Tài khoản chưa có email: nút mờ, rê chuột thấy lý do.
     */
    #[Unexposed]
    protected function sendTestAction(string $name, bool $confirm): Action
    {
        $hasEmail = fn (): bool => filled(auth()->user()?->email);

        $action = Action::make($name)->label('Gửi thử tới email của tôi')->color('gray')
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->disabled(fn () => ! $hasEmail())
            ->tooltip(fn () => $hasEmail()
                ? 'Gửi về email tài khoản đang đăng nhập, tối đa '.self::TEST_EMAILS_PER_10_MINUTES.' lần / 10 phút. Không gửi cho khách.'
                : 'Tài khoản của bạn chưa có email. Thêm email ở trang "Người dùng" để gửi thử.')
            ->authorize(fn () => static::canAccess())
            ->action(fn () => $this->sendTestEmail());

        if ($confirm) {
            $action->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedPaperAirplane)
                ->modalHeading('Gửi thử email báo cáo?')
                ->modalDescription(fn () => 'Email mẫu (bài làm gần nhất, chữ đang gõ) sẽ gửi tới '
                    .ReportController::maskEmail((string) auth()->user()?->email).', email tài khoản đang đăng nhập. Không gửi cho khách. '
                    .'Tối đa '.self::TEST_EMAILS_PER_10_MINUTES.' lần / 10 phút.')
                ->modalSubmitActionLabel('Gửi thử');
        }

        return $action;
    }

    #[Unexposed]
    protected function testEmailNote(): string
    {
        $address = (string) auth()->user()?->email;

        return $address === ''
            ? 'Muốn gửi thử: thêm email cho tài khoản của bạn ở trang "Người dùng".'
            : 'Bấm "Gửi thử tới email của tôi" để nhận bản này ở '.ReportController::maskEmail($address)
                .' (tối đa '.self::TEST_EMAILS_PER_10_MINUTES.' lần / 10 phút).';
    }

    #[Unexposed]
    protected function emailPreviewHtml(): HtmlString
    {
        $email = app(PagePreview::class)->email($this->draftValues());
        if ($email === null) {
            return new HtmlString('<p>Chưa có bài làm nào đã nhập mã xác nhận, nên chưa xem trước được email.</p>');
        }

        return new HtmlString('<p style="margin-bottom:.75rem"><strong>Tiêu đề:</strong> '.e($email['subject']).'</p>'
            .'<iframe title="Xem trước email" sandbox srcdoc="'.e($email['html']).'" style="width:100%;height:72vh;min-height:520px;border:1px solid #e5e7eb;border-radius:.5rem;background:#f5f3ee"></iframe>');
    }

    /**
     * Gửi email báo cáo mẫu tới email tài khoản của người đang sửa (không qua hàng đợi, để báo ngay gửi được hay không).
     */
    public function sendTestEmail(): void
    {
        abort_unless(static::canAccess(), 404);
        $user = auth()->user();
        $address = (string) $user?->email;
        abort_if($address === '', 404);

        $limiter = 'report-test-email:'.$user->getKey();
        if (RateLimiter::tooManyAttempts($limiter, self::TEST_EMAILS_PER_10_MINUTES)) {
            Notification::make()->warning()->title('Bạn đã gửi thử nhiều lần')->body('Vui lòng đợi vài phút rồi thử lại.')->send();

            return;
        }

        $email = app(PagePreview::class)->email($this->draftValues());
        if ($email === null) {
            Notification::make()->warning()->title('Chưa có bài làm nào để gửi thử')->send();

            return;
        }

        RateLimiter::hit($limiter, 600);

        try {
            Mail::to($address)->send((new Mailable)->html($email['html'])->subject('[Gửi thử] '.$email['subject']));
        } catch (Throwable $e) {
            // Không ghi email vào log.
            Log::warning('Gửi thử email báo cáo lỗi', ['user_id' => $user->getKey(), 'error' => $e->getMessage()]);
            Notification::make()->danger()->title('Chưa gửi được email thử')->body('Kiểm tra cài đặt gửi email của máy chủ rồi thử lại.')->send();

            return;
        }

        Notification::make()->success()->title('Đã gửi thử tới '.ReportController::maskEmail($address))
            ->body('Kiểm tra hộp thư (cả mục Thư rác).')->send();
    }
}
