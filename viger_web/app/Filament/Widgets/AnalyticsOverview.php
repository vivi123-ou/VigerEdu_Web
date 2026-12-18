<?php

namespace App\Filament\Widgets;

use App\Support\GoogleAnalytics;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Số liệu Google Analytics: đang truy cập + 28 ngày qua so với 28 ngày trước đó. */
class AnalyticsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = -4;

    protected ?string $heading = 'Lượt truy cập website (Google Analytics)';

    protected ?string $pollingInterval = '60s';

    protected function getDescription(): ?string
    {
        return GoogleAnalytics::configured() ? '28 ngày qua, so với 28 ngày trước đó. Số liệu cập nhật mỗi 15 phút.' : null;
    }

    protected function getStats(): array
    {
        if (! GoogleAnalytics::configured()) {
            return [
                Stat::make('Google Analytics', 'Chưa kết nối')
                    ->description('Tài khoản chính vào Cấu hình hệ thống > Kết nối Google Analytics để kết nối.')
                    ->icon(Heroicon::OutlinedChartBar)
                    ->color('gray'),
            ];
        }

        $sum = GoogleAnalytics::summary(28);
        $live = GoogleAnalytics::realtimeUsers();

        if ($sum === null) {
            return [
                Stat::make('Google Analytics', 'Không đọc được số liệu')
                    ->description(GoogleAnalytics::lastError() ?? 'Kiểm tra mã thuộc tính và quyền của tài khoản dịch vụ.')
                    ->icon(Heroicon::OutlinedExclamationTriangle)
                    ->color('danger'),
            ];
        }

        return [
            Stat::make('Đang truy cập', $live ?? '-')
                ->description('trong 30 phút gần nhất')
                ->icon(Heroicon::OutlinedSignal)
                ->color('success'),
            $this->compare('Người dùng', $sum['users'], Heroicon::OutlinedUsers),
            $this->compare('Lượt xem trang', $sum['views'], Heroicon::OutlinedEye),
            $this->compare('Phiên truy cập', $sum['sessions'], Heroicon::OutlinedCursorArrowRays)
                ->description($this->change($sum['sessions']).' · TB '.gmdate('i:s', (int) $sum['duration'][0]).' phút/phiên'),
        ];
    }

    /** @param array{0: int, 1: int} $pair */
    private function compare(string $label, array $pair, $icon): Stat
    {
        [$now, $prev] = $pair;

        return Stat::make($label, number_format($now, 0, ',', '.'))
            ->description($this->change($pair))
            ->descriptionIcon($now >= $prev ? Heroicon::OutlinedArrowTrendingUp : Heroicon::OutlinedArrowTrendingDown)
            ->color($now >= $prev ? 'success' : 'danger')
            ->icon($icon);
    }

    /** @param array{0: int|float, 1: int|float} $pair */
    private function change(array $pair): string
    {
        [$now, $prev] = $pair;

        if ($prev == 0) {
            return $now > 0 ? 'mới so với kỳ trước' : 'không đổi';
        }

        $pct = round(($now - $prev) / $prev * 100);

        return ($pct >= 0 ? '+' : '').$pct.'% so với kỳ trước';
    }
}
