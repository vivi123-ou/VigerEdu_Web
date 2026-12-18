<?php

namespace Tests\Feature;

use App\Filament\Widgets\AnalyticsChannelsChart;
use App\Filament\Widgets\AnalyticsOverview;
use App\Filament\Widgets\AnalyticsTopPages;
use App\Filament\Widgets\AnalyticsTrafficChart;
use App\Models\User;
use App\Support\GoogleAnalytics;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class AnalyticsDashboardTest extends TestCase
{
    use RefreshDatabase;

    private string $credentials;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'ADMIN', 'active' => true]));
        Filament::setCurrentPanel('admin');
    }

    protected function tearDown(): void
    {
        if (isset($this->credentials) && is_file($this->credentials)) {
            unlink($this->credentials);
        }
        parent::tearDown();
    }

    private function connect(bool $fakeGoogle = true): void
    {
        $this->credentials = tempnam(sys_get_temp_dir(), 'ga').'.json';
        file_put_contents($this->credentials, '{"type":"service_account"}');
        config(['services.google_analytics.property_id' => '123456789', 'services.google_analytics.credentials' => $this->credentials]);
        Cache::put('google_analytics:token', 'test-token', 600); // bỏ qua bước lấy token thật

        if (! $fakeGoogle) {
            return;
        }

        $row = fn (array $dims, array $metrics) => [
            'dimensionValues' => array_map(fn ($v) => ['value' => $v], $dims),
            'metricValues' => array_map(fn ($v) => ['value' => (string) $v], $metrics),
        ];

        Http::fake(function ($request) use ($row) {
            $body = $request->data();

            if (str_ends_with($request->url(), ':runRealtimeReport')) {
                return Http::response(['rows' => [$row([], [7])]]);
            }
            if (count($body['dateRanges'] ?? []) === 2) {
                return Http::response(['rows' => [$row(['now'], [1200, 1500, 4300, 95.5]), $row(['prev'], [1000, 1400, 4000, 80])]]);
            }

            return match ($body['dimensions'][0]['name'] ?? null) {
                'date' => Http::response(['rows' => [$row([now()->format('Ymd')], [40, 120])]]),
                'pagePath' => Http::response(['rows' => [$row(['/giao-duc-tai-duc', 'Giáo dục tại Đức - VIGER.EDU.VN'], [900, 600])]]),
                'sessionDefaultChannelGroup' => Http::response(['rows' => [$row(['Organic Search'], [800]), $row(['Direct'], [500])]]),
                default => Http::response([], 400),
            };
        });
    }

    public function test_not_connected_shows_setup_hint_and_hides_charts(): void
    {
        config(['services.google_analytics.property_id' => null]);

        Livewire::test(AnalyticsOverview::class)->assertSee('Chưa kết nối');
        $this->assertFalse(AnalyticsTrafficChart::canView());
        $this->assertFalse(AnalyticsTopPages::canView());
        $this->get('/admin')->assertOk();
    }

    public function test_overview_shows_numbers_and_change(): void
    {
        $this->connect();

        Livewire::test(AnalyticsOverview::class)
            ->assertSee('Đang truy cập')
            ->assertSee('1.200')          // người dùng
            ->assertSee('+20% so với kỳ trước')
            ->assertSee('4.300')          // lượt xem
            ->assertSee('01:35 phút/phiên');

        Http::assertSent(fn ($r) => $r->hasHeader('Authorization', 'Bearer test-token')
            && str_contains($r->url(), 'properties/123456789:runReport'));
    }

    public function test_charts_and_top_pages(): void
    {
        $this->connect();

        $daily = GoogleAnalytics::daily(7);
        $this->assertCount(7, $daily);
        $this->assertSame(120, end($daily)['views']);
        $this->assertSame(['Tìm kiếm Google (tự nhiên)' => 800, 'Truy cập trực tiếp' => 500], GoogleAnalytics::channels(28));

        Livewire::test(AnalyticsTrafficChart::class)->assertOk();
        Livewire::test(AnalyticsChannelsChart::class)->assertOk();
        Livewire::test(AnalyticsTopPages::class)
            ->assertSee('Giáo dục tại Đức')
            ->assertSee('/giao-duc-tai-duc')
            ->assertSee('900');
    }

    public function test_google_error_does_not_break_dashboard(): void
    {
        $this->connect(fakeGoogle: false);
        Http::fake(['*' => Http::response(['error' => ['message' => 'User does not have sufficient permissions for this property.']], 403)]);

        Livewire::test(AnalyticsOverview::class)
            ->assertSee('Không đọc được số liệu')
            ->assertSee('sufficient permissions');
        $this->get('/admin')->assertOk();
    }
}
