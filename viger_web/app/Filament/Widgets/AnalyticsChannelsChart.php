<?php

namespace App\Filament\Widgets;

use App\Support\GoogleAnalytics;
use Filament\Widgets\ChartWidget;

/** Khách đến từ đâu: Google, truy cập trực tiếp, mạng xã hội... (số phiên). */
class AnalyticsChannelsChart extends ChartWidget
{
    protected static ?int $sort = -2;

    protected ?string $heading = 'Khách đến từ đâu';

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
        $channels = GoogleAnalytics::channels((int) $this->filter) ?? [];

        return [
            'datasets' => [[
                'label' => 'Phiên truy cập',
                'data' => array_values($channels),
                'backgroundColor' => array_slice(['#c1121f', '#3b4a6b', '#e9a23b', '#2f855a', '#7b61c4', '#0e7490', '#9ca3af', '#d946ef'], 0, count($channels)),
            ]],
            'labels' => array_keys($channels),
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
