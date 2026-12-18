<?php

namespace App\Filament\Widgets;

use App\Support\GoogleAnalytics;
use Filament\Widgets\Widget;

/** 10 trang được xem nhiều nhất (Google Analytics). */
class AnalyticsTopPages extends Widget
{
    protected static ?int $sort = -1;

    protected string $view = 'filament.widgets.analytics-top-pages';

    public string $period = '28';

    public static function canView(): bool
    {
        return GoogleAnalytics::configured();
    }

    protected function getViewData(): array
    {
        return [
            'pages' => GoogleAnalytics::topPages((int) $this->period) ?? [],
            'periods' => GoogleAnalytics::PERIODS,
        ];
    }
}
