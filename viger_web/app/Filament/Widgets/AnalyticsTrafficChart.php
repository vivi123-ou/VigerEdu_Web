<?php

namespace App\Filament\Widgets;

use App\Support\GoogleAnalytics;
use Filament\Widgets\ChartWidget;

/** Người dùng và lượt xem trang theo ngày (Google Analytics). */
class AnalyticsTrafficChart extends ChartWidget
{
    protected static ?int $sort = -3;

    protected int|string|array $columnSpan = 'full';

    protected ?string $heading = 'Lượt truy cập theo ngày';

    protected ?string $maxHeight = '280px';

    public ?string $filter = '28';

    public static function canView(): bool
    {
        return GoogleAnalytics::configured();
    }

    protected function getFilters(): ?array
    {
        return GoogleAnalytics::PERIODS;
    }

    protected function getData(): array
    {
        $rows = GoogleAnalytics::daily((int) $this->filter) ?? [];

        return [
            'datasets' => [
                ['label' => 'Lượt xem trang', 'data' => array_column($rows, 'views'), 'borderColor' => '#c1121f', 'backgroundColor' => 'rgba(193,18,31,.12)', 'fill' => true, 'tension' => .3],
                ['label' => 'Người dùng', 'data' => array_column($rows, 'users'), 'borderColor' => '#3b4a6b', 'backgroundColor' => 'transparent', 'tension' => .3],
            ],
            'labels' => array_column($rows, 'date'),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
