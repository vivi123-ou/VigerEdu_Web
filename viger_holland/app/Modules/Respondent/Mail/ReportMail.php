<?php

namespace App\Modules\Respondent\Mail;

use App\Modules\Assessment\Models\TestSession;
use App\Modules\Assessment\Support\CustomerReport;
use App\Modules\Assessment\Support\ReportLayout;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Làm gì:   Email "Báo cáo kết quả trắc nghiệm Holland" khi khách bấm "Gửi báo cáo vào email" (Thầy yêu cầu 03/12/2026).
 *           Nội dung báo cáo nằm ngay trong email (mã, giải thích, mức độ 6 nhóm, ngành, đọc thêm, liên hệ);
 *           KHÔNG có link mở báo cáo, không họ tên. Chỉ gửi tới email khách đã nhập đúng mã xác nhận.
 *           Gửi qua hàng đợi để khách bấm là thấy "Đã gửi" ngay. Chữ lấy từ admin "Báo cáo khách".
 * Ai gọi:   ReportController::email().
 * Dữ liệu:  test_sessions.result (qua CustomerReport), cài đặt report_email_*.
 */
class ReportMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public TestSession $session) {}

    public function envelope(): Envelope
    {
        $report = CustomerReport::make($this->session);

        return new Envelope(subject: strtr((string) setting('report_email_subject', 'Kết quả trắc nghiệm Holland của bạn: {ma} – {nhom}'), [
            '{ma}' => $report['code'], '{nhom}' => implode(', ', $report['names']),
        ]));
    }

    public function content(): Content
    {
        $report = CustomerReport::make($this->session);

        return new Content(view: 'emails.report', with: [
            'report' => $report,
            'links' => ReportLayout::links($report['code']),
            'sections' => collect(ReportLayout::visibleSections($report))->keyBy('key'),
        ]);
    }
}
