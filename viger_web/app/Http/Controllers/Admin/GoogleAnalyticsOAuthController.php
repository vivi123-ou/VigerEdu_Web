<?php

namespace App\Http\Controllers\Admin;

use App\Filament\Pages\ManageGoogleAnalytics;
use App\Http\Controllers\Controller;
use App\Models\AccountLog;
use App\Support\GoogleAnalyticsConnection;
use Filament\Notifications\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Đăng nhập Google để cấp quyền xem Analytics cho Dashboard (chỉ tài khoản chính).
 * /admin/google-analytics/connect  => chuyển sang trang đồng ý của Google
 * /admin/google-analytics/callback => Google trả mã về, đổi lấy refresh token, lưu mã hoá.
 */
class GoogleAnalyticsOAuthController extends Controller
{
    public function connect(Request $request)
    {
        $this->authorizeOwner($request);
        abort_unless(GoogleAnalyticsConnection::hasClient(), 404);

        $state = Str::random(40);
        $request->session()->put('ga_oauth_state', $state);

        return redirect()->away(GoogleAnalyticsConnection::authUrl($state));
    }

    public function callback(Request $request)
    {
        $this->authorizeOwner($request);

        $expected = $request->session()->pull('ga_oauth_state');
        if (! $expected || ! hash_equals($expected, (string) $request->query('state'))) {
            return $this->back('danger', 'Phiên kết nối không hợp lệ hoặc đã hết hạn. Vui lòng bấm Kết nối lại.');
        }

        if ($request->filled('error')) {
            return $this->back('warning', 'Chưa kết nối: bạn đã huỷ hoặc Google từ chối ('.Str::limit((string) $request->query('error'), 60).').');
        }

        try {
            $tokens = GoogleAnalyticsConnection::exchange((string) $request->query('code'));
        } catch (\Throwable $e) {
            Log::warning('Kết nối Google Analytics thất bại: '.$e->getMessage());

            return $this->back('danger', $e->getMessage());
        }

        // Giữ thuộc tính đã chọn nếu kết nối lại cùng tài khoản
        $old = GoogleAnalyticsConnection::data();
        GoogleAnalyticsConnection::save([
            ...(($old['email'] ?? null) === $tokens['email'] ? $old : []),
            'refresh_token' => $tokens['refresh_token'],
            'email' => $tokens['email'],
            'connected_at' => now()->toDateTimeString(),
        ]);
        Cache::forget('google_analytics:token');
        AccountLog::record('ga_connected', null, ['google_account' => $tokens['email']]);

        return $this->back('success', 'Đã kết nối Google Analytics'.($tokens['email'] ? ' bằng tài khoản '.$tokens['email'] : '').'. Hãy chọn thuộc tính để hiện số liệu.');
    }

    private function authorizeOwner(Request $request): void
    {
        abort_unless($request->user()?->isOwner(), 403);
    }

    private function back(string $status, string $message)
    {
        Notification::make()->status($status)->title($message)->send();

        return redirect(ManageGoogleAnalytics::getUrl());
    }
}
