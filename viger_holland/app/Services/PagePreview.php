<?php

namespace App\Services;

use App\Models\Setting;
use App\Modules\Assessment\Models\TestSession;
use App\Modules\Assessment\Support\CustomerReport;

/**
 * Nút "Xem trước": dựng trang khách với giá trị đang gõ (chưa lưu, không ghi database).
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
