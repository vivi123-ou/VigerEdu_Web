<?php

namespace App\Support;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Kết nối Google Analytics bằng cách ĐĂNG NHẬP tài khoản Google (OAuth), thay cho tài khoản dịch vụ.
 * Tài khoản chính bấm "Kết nối" ở trang Cấu hình hệ thống > Kết nối Google Analytics, đồng ý quyền
 * "xem số liệu Analytics"; refresh token + thuộc tính GA chọn được lưu MÃ HOÁ ở
 * storage/app/private/google-analytics-oauth.json (không vào git, không truy cập được từ web).
 * OAuth client: GA_OAUTH_CLIENT_ID/SECRET, để trống thì dùng chung client của sao lưu Google Drive
 * (GOOGLE_DRIVE_CLIENT_ID/SECRET). Redirect URI cần khai báo: route('admin.google-analytics.callback').
 */
class GoogleAnalyticsConnection
{
    public const SCOPES = ['https://www.googleapis.com/auth/analytics.readonly', 'openid', 'email'];

    public static function clientId(): ?string
    {
        return config('services.google_analytics.oauth_client_id') ?: (config('filesystems.disks.google.clientId') ?: null);
    }

    public static function clientSecret(): ?string
    {
        return config('services.google_analytics.oauth_client_secret') ?: (config('filesystems.disks.google.clientSecret') ?: null);
    }

    public static function hasClient(): bool
    {
        return filled(static::clientId()) && filled(static::clientSecret());
    }

    public static function redirectUri(): string
    {
        return route('admin.google-analytics.callback');
    }

    public static function path(): string
    {
        return (string) (config('services.google_analytics.oauth_store') ?: storage_path('app/private/google-analytics-oauth.json'));
    }

    /** @return array{refresh_token?: string, email?: string, property_id?: string, property_name?: string, connected_at?: string} */
    public static function data(): array
    {
        if (! is_file(static::path())) {
            return [];
        }

        try {
            return (array) json_decode(Crypt::decryptString((string) file_get_contents(static::path())), true);
        } catch (\Throwable) {
            return []; // APP_KEY đổi => phải kết nối lại
        }
    }

    public static function save(array $data): void
    {
        if (! is_dir(dirname(static::path()))) {
            mkdir(dirname(static::path()), 0755, true);
        }

        file_put_contents(static::path(), Crypt::encryptString(json_encode($data)));
    }

    public static function forget(): void
    {
        if (is_file(static::path())) {
            unlink(static::path());
        }
    }

    public static function connected(): bool
    {
        return filled(static::data()['refresh_token'] ?? null) && static::hasClient();
    }

    public static function authUrl(string $state): string
    {
        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
            'client_id' => static::clientId(),
            'redirect_uri' => static::redirectUri(),
            'response_type' => 'code',
            'scope' => implode(' ', self::SCOPES),
            'access_type' => 'offline',
            'prompt' => 'consent', // luôn trả refresh token
            'include_granted_scopes' => 'true',
            'state' => $state,
        ]);
    }

    /** Đổi mã Google trả về lấy refresh token + email tài khoản. */
    public static function exchange(string $code): array
    {
        $response = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
            'code' => $code,
            'client_id' => static::clientId(),
            'client_secret' => static::clientSecret(),
            'redirect_uri' => static::redirectUri(),
            'grant_type' => 'authorization_code',
        ]);

        if (! $response->successful() || blank($response->json('refresh_token'))) {
            throw new \RuntimeException('Google không cấp quyền: ' . ($response->json('error_description') ?? $response->json('error') ?? 'thiếu refresh token'));
        }

        // Màn hình đồng ý của Google cho bỏ tích từng quyền => thiếu quyền Analytics thì báo ngay, không lưu kết nối
        $granted = preg_split('/\s+/', (string) $response->json('scope'), -1, PREG_SPLIT_NO_EMPTY);
        if ($granted !== [] && ! in_array(self::SCOPES[0], $granted, true)) {
            throw new \RuntimeException('Chưa cấp quyền xem Google Analytics. Bấm Kết nối lại và tích ô "Xem dữ liệu Google Analytics" ở màn hình của Google.');
        }

        $email = null;
        if ($idToken = $response->json('id_token')) {
            $payload = json_decode(base64_decode(strtr(explode('.', $idToken)[1] ?? '', '-_', '+/')), true);
            $email = $payload['email'] ?? null;
        }

        return ['refresh_token' => (string) $response->json('refresh_token'), 'email' => $email];
    }

    /** Access token (1 giờ) từ refresh token. */
    public static function accessToken(): string
    {
        $response = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
            'client_id' => static::clientId(),
            'client_secret' => static::clientSecret(),
            'refresh_token' => static::data()['refresh_token'] ?? '',
            'grant_type' => 'refresh_token',
        ]);

        if (! $response->successful()) {
            throw new \RuntimeException('Kết nối Google đã hết hiệu lực (' . ($response->json('error') ?? $response->status()) . '). Vào "Kết nối Google Analytics" để kết nối lại.');
        }

        return (string) $response->json('access_token');
    }

    /**
     * Các thuộc tính GA tài khoản này xem được (cần bật "Google Analytics Admin API").
     *
     * @return array<string, string>|null mã số => "Tài khoản › Thuộc tính"; null = không đọc được (nhập mã tay)
     */
    public static function properties(): ?array
    {
        try {
            $response = Http::withToken(static::accessToken())->timeout(15)
                ->get('https://analyticsadmin.googleapis.com/v1beta/accountSummaries', ['pageSize' => 200]);

            if (! $response->successful()) {
                return null;
            }

            $out = [];
            foreach ($response->json('accountSummaries') ?? [] as $account) {
                foreach ($account['propertySummaries'] ?? [] as $property) {
                    $id = Str::after((string) $property['property'], 'properties/');
                    $out[$id] = ($account['displayName'] ?? '') . ' › ' . ($property['displayName'] ?? $id) . " ({$id})";
                }
            }

            return $out;
        } catch (\Throwable) {
            return null;
        }
    }
}
