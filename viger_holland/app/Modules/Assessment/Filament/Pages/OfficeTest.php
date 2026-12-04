<?php

namespace App\Modules\Assessment\Filament\Pages;

use App\Filament\Concerns\UsesAdminMenu;
use App\Modules\Assessment\Models\TestSession;
use App\Modules\Assessment\Support\OfficeMode;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Làm gì:   Trang "Làm bài tại văn phòng" (Thầy yêu cầu 04/12/2026): nút "Mở bài làm cho khách" mở bài trắc nghiệm ở thẻ mới
 *           cho khách đến trực tiếp (không giới hạn số lần, không cần mã email), kèm các lượt đã mở hôm nay trên tài khoản này
 *           (mã báo cáo, mã Holland, đã xem báo cáo chưa; không có họ tên, liên lạc). Kết quả gửi CRM với nhãn "Test".
 * Ai gọi:   Filament (/admin/lam-bai-tai-van-phong). Quyền: tests.office (quản trị viên, nhân viên).
 * Dữ liệu:  test_sessions (is_test, office_user_id).
 */
class OfficeTest extends Page
{
    use UsesAdminMenu;

    protected static ?string $slug = 'lam-bai-tai-van-phong';

    protected static string $menuKey = 'office-test';

    protected string $view = 'filament.pages.office-test';

    public static function canAccess(): bool
    {
        return OfficeMode::staff(request());
    }

    public function getTitle(): string|Htmlable
    {
        return static::getNavigationLabel();
    }

    public function getSubheading(): string|Htmlable|null
    {
        return static::menuItem()['summary'] ?? null;
    }

    protected function getHeaderActions(): array
    {
        return [static::helpAction()];
    }

    /**
     * Lượt làm bài tại văn phòng hôm nay do tài khoản này mở (mới nhất trên).
     *
     * @return list<array{time: string, code: string, status: string}>
     */
    public function getTodaySessions(): array
    {
        return TestSession::query()->where('is_test', true)->where('office_user_id', auth()->id())
            ->where('started_at', '>=', now()->startOfDay())->latest('id')->limit(30)->get()
            ->map(fn (TestSession $s) => [
                'time' => $s->started_at->timezone(config('app.timezone'))->format('H:i'),
                'code' => (string) ($s->code2 ?? '—'),
                'status' => match (true) {
                    $s->verified_at !== null => 'Đã xem báo cáo',
                    $s->status === TestSession::STATUS_IN_PROGRESS => 'Đang làm bài',
                    default => 'Làm xong, chưa điền thông tin',
                },
            ])->all();
    }
}
