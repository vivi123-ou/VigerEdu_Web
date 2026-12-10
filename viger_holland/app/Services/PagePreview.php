<?php

namespace App\Services;

use App\Models\Setting;
use App\Modules\Assessment\Models\TestSession;
use App\Modules\Assessment\Support\CustomerReport;
use App\Modules\Respondent\Mail\ReportMail;

/**
 * Nút "Xem trước" / "Xem trước email": dựng trang khách hoặc email báo cáo với giá trị đang gõ (chưa lưu, không ghi database).
 */
final class PagePreview
{
    /**
     * Báo cáo khách xem trước: bài làm đã xác nhận gần nhất (có dữ liệu thật để thấy đúng bố cục); chưa có thì báo.
     */
    private function report(): string
    {
        $session = TestSession::query()->whereNotNull('verified_at')->whereNotNull('result')->latest('id')->first();

        return view('public.report-preview', ['report' => $session ? CustomerReport::make($session) : null])->render();
    }

    /**
     * Email báo cáo đúng như khách sẽ nhận, dùng chữ đang gõ và bài làm đã xác nhận gần nhất. Chưa có bài làm nào thì trả null.
     *
     * @param  array<string, mixed>  $values
     * @return array{subject: string, html: string}|null
     */
    public function email(array $values): ?array
    {
        $session = TestSession::query()->whereNotNull('verified_at')->whereNotNull('result')->latest('id')->first();
        if ($session === null) {
            return null;
        }

        Setting::preview($values);

        try {
            $mail = new ReportMail($session);

            return ['subject' => (string) $mail->envelope()->subject, 'html' => $mail->render()];
        } finally {
            Setting::preview([]);
        }
    }

    /**
     * @param  array<string, string>  $values
     */
    public function render(string $target, array $values): string
    {
        Setting::preview($values);

        try {
            return match ($target) {
                'embed' => view('public.embed', ['isPreview' => true])->render(),
                'report' => $this->report(),
                default => view('public.home', ['isPreview' => true])->render(),
            };
        } finally {
            // Giá trị xem trước chỉ dùng cho lần dựng trang này.
            Setting::preview([]);
        }
    }
}
