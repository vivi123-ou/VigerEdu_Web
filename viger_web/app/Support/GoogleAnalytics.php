<?php

namespace App\Support;

use Google\Auth\Credentials\ServiceAccountCredentials;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Đọc số liệu Google Analytics 4 (Data API, REST) cho các widget ở Dashboard admin.
 * Cấu hình (.env): GA_PROPERTY_ID = mã thuộc tính dạng số (không phải "G-..."),
 *                  GA_CREDENTIALS  = đường dẫn file JSON của tài khoản dịch vụ Google Cloud
 *                                    (đã được thêm quyền "Người xem" trong thuộc tính GA).
 * Kết quả được lưu đệm (báo cáo 15 phút, đang truy cập 1 phút) để không gọi Google mỗi lần mở Dashboard.
 * Lỗi (sai quyền, sai mã...) => trả null, ghi log ngắn, widget hiện thông báo thay vì làm hỏng Dashboard.
 */
class GoogleAnalytics
{
    private const API = 'https://analyticsdata.googleapis.com/v1beta/properties/';

    private const SCOPE = 'https://www.googleapis.com/auth/analytics.readonly';

    public const PERIODS = [7 => '7 ngày qua', 28 => '28 ngày qua', 90 => '90 ngày qua'];

    public static function propertyId(): ?string
    {
        // .env (GA_PROPERTY_ID) ưu tiên; không có thì thuộc tính đã chọn ở trang Kết nối Google Analytics
        $id = trim((string) (config('services.google_analytics.property_id') ?: (GoogleAnalyticsConnection::data()['property_id'] ?? '')));

        return $id !== '' ? $id : null;
    }

    public static function credentialsPath(): ?string
    {
        $path = (string) config('services.google_analytics.credentials');

        if ($path === '') {
            return null;
        }

        return str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\/]/', $path) ? $path : base_path($path);
    }

    public static function configured(): bool
    {
        $path = static::credentialsPath();

        return static::propertyId() !== null
            && (($path !== null && is_file($path)) || GoogleAnalyticsConnection::connected());
    }

    /** @return array{users: array{0: int, 1: int}, sessions: array{0: int, 1: int}, views: array{0: int, 1: int}, duration: array{0: float, 1: float}}|null [kỳ này, kỳ trước] */
    public static function summary(int $days): ?array
    {
        return static::remember("summary:{$days}", 900, function () use ($days) {
            $data = static::report([
                'dateRanges' => [
                    ['startDate' => $days.'daysAgo', 'endDate' => 'today', 'name' => 'now'],
                    ['startDate' => ($days * 2).'daysAgo', 'endDate' => ($days + 1).'daysAgo', 'name' => 'prev'],
                ],
                'metrics' => [['name' => 'activeUsers'], ['name' => 'sessions'], ['name' => 'screenPageViews'], ['name' => 'averageSessionDuration']],
            ]);

            $out = ['users' => [0, 0], 'sessions' => [0, 0], 'views' => [0, 0], 'duration' => [0.0, 0.0]];

            foreach ($data['rows'] ?? [] as $row) {
                // Có 2 khoảng thời gian => GA thêm cột dateRange ("now" / "prev")
                $i = ($row['dimensionValues'][0]['value'] ?? 'now') === 'prev' ? 1 : 0;
                $m = array_column($row['metricValues'] ?? [], 'value');
                $out['users'][$i] = (int) ($m[0] ?? 0);
                $out['sessions'][$i] = (int) ($m[1] ?? 0);
                $out['views'][$i] = (int) ($m[2] ?? 0);
                $out['duration'][$i] = (float) ($m[3] ?? 0);
            }

            return $out;
        });
    }

    /** @return list<array{date: string, users: int, views: int}>|null theo ngày, đủ cả ngày không có lượt truy cập */
    public static function daily(int $days): ?array
    {
        return static::remember("daily:{$days}", 900, function () use ($days) {
            $data = static::report([
                'dateRanges' => [['startDate' => ($days - 1).'daysAgo', 'endDate' => 'today']],
                'dimensions' => [['name' => 'date']],
                'metrics' => [['name' => 'activeUsers'], ['name' => 'screenPageViews']],
                'orderBys' => [['dimension' => ['dimensionName' => 'date']]],
                'keepEmptyRows' => true,
            ]);

            $byDate = [];
            foreach ($data['rows'] ?? [] as $row) {
                $byDate[$row['dimensionValues'][0]['value']] = [(int) $row['metricValues'][0]['value'], (int) $row['metricValues'][1]['value']];
            }

            $out = [];
            for ($d = $days - 1; $d >= 0; $d--) {
                $date = now()->subDays($d);
                [$users, $views] = $byDate[$date->format('Ymd')] ?? [0, 0];
                $out[] = ['date' => $date->format('d/m'), 'users' => $users, 'views' => $views];
            }

            return $out;
        });
    }

    /** @return list<array{path: string, title: string, views: int, users: int}>|null */
    public static function topPages(int $days, int $limit = 10): ?array
    {
        return static::remember("pages:{$days}:{$limit}", 900, function () use ($days, $limit) {
            $data = static::report([
                'dateRanges' => [['startDate' => $days.'daysAgo', 'endDate' => 'today']],
                'dimensions' => [['name' => 'pagePath'], ['name' => 'pageTitle']],
                'metrics' => [['name' => 'screenPageViews'], ['name' => 'activeUsers']],
                'orderBys' => [['metric' => ['metricName' => 'screenPageViews'], 'desc' => true]],
                'limit' => $limit,
            ]);

            return array_map(fn ($row) => [
                'path' => (string) $row['dimensionValues'][0]['value'],
                'title' => (string) $row['dimensionValues'][1]['value'],
                'views' => (int) $row['metricValues'][0]['value'],
                'users' => (int) $row['metricValues'][1]['value'],
            ], $data['rows'] ?? []);
        });
    }

    /** Nguồn truy cập (Google tìm kiếm, Trực tiếp, Mạng xã hội...) => số phiên. @return array<string, int>|null */
    public static function channels(int $days): ?array
    {
        return static::remember("channels:{$days}", 900, function () use ($days) {
            $data = static::report([
                'dateRanges' => [['startDate' => $days.'daysAgo', 'endDate' => 'today']],
                'dimensions' => [['name' => 'sessionDefaultChannelGroup']],
                'metrics' => [['name' => 'sessions']],
                'orderBys' => [['metric' => ['metricName' => 'sessions'], 'desc' => true]],
                'limit' => 8,
            ]);

            $out = [];
            foreach ($data['rows'] ?? [] as $row) {
                $out[self::channelLabel((string) $row['dimensionValues'][0]['value'])] = (int) $row['metricValues'][0]['value'];
            }

            return $out;
        });
    }

    /** Người đang truy cập (30 phút gần nhất). */
    public static function realtimeUsers(): ?int
    {
        return static::remember('realtime', 60, function () {
            $data = static::request('runRealtimeReport', ['metrics' => [['name' => 'activeUsers']]]);

            return (int) ($data['rows'][0]['metricValues'][0]['value'] ?? 0);
        });
    }

    public static function channelLabel(string $channel): string
    {
        return [
            'Organic Search' => 'Tìm kiếm Google (tự nhiên)',
            'Direct' => 'Truy cập trực tiếp',
            'Organic Social' => 'Mạng xã hội',
            'Paid Social' => 'Quảng cáo mạng xã hội',
            'Paid Search' => 'Quảng cáo tìm kiếm',
            'Referral' => 'Từ website khác',
            'Email' => 'Email',
            'Organic Video' => 'Video',
            'Unassigned' => 'Chưa xác định',
        ][$channel] ?? $channel;
    }

    private static function report(array $body): array
    {
        return static::request('runReport', $body);
    }

    private static function request(string $method, array $body): array
    {
        $response = Http::withToken(static::accessToken())
            ->timeout(15)
            ->post(self::API.static::propertyId().':'.$method, $body);

        if (! $response->successful()) {
            throw new \RuntimeException('Google Analytics trả lỗi HTTP '.$response->status().': '.mb_substr((string) $response->json('error.message', ''), 0, 200));
        }

        return (array) $response->json();
    }

    private static function accessToken(): string
    {
        return Cache::remember('google_analytics:token', 3000, function () {
            // Không có file tài khoản dịch vụ => dùng kết nối bằng tài khoản Google (OAuth)
            $path = static::credentialsPath();
            if ($path === null || ! is_file($path)) {
                return GoogleAnalyticsConnection::accessToken();
            }

            $json = json_decode((string) file_get_contents((string) static::credentialsPath()), true);
            $token = (new ServiceAccountCredentials(self::SCOPE, (array) $json))->fetchAuthToken();

            return (string) ($token['access_token'] ?? throw new \RuntimeException('Không lấy được access token Google.'));
        });
    }

    /** Lưu đệm kết quả; lỗi => null (không lưu đệm lỗi quá 1 phút để sửa cấu hình xong thấy ngay). */
    private static function remember(string $key, int $seconds, \Closure $callback): mixed
    {
        if (! static::configured()) {
            return null;
        }

        $cacheKey = 'google_analytics:'.static::propertyId().':'.$key;

        if (Cache::has($cacheKey.':error')) {
            return null;
        }

        try {
            return Cache::remember($cacheKey, $seconds, $callback);
        } catch (\Throwable $e) {
            Log::warning('Google Analytics: '.$e->getMessage());
            Cache::put($cacheKey.':error', true, 60);
            Cache::put('google_analytics:last_error', mb_substr($e->getMessage(), 0, 300), 600);

            return null;
        }
    }

    public static function lastError(): ?string
    {
        return Cache::get('google_analytics:last_error');
    }
}
