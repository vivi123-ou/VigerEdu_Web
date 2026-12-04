<?php

namespace App\Providers;

use App\Modules\Assessment\Support\OfficeMode;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // An toàn dữ liệu: chặn migrate:fresh / migrate:reset / db:wipe khi chạy thật.
        DB::prohibitDestructiveCommands($this->app->isProduction());

        // Chạy sau Cloudflare / proxy của host: khai báo proxy tin cậy để lấy đúng IP thật của khách (chặn IP mới đúng người).
        if (filled($proxies = config('security.trusted_proxies'))) {
            TrustProxies::at($proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }

        // API: tối đa 60 lần / phút / địa chỉ IP.
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));

        // Trang khách: mỗi việc một bộ đếm riêng theo địa chỉ IP (viết "throttle:5,1" thì mọi route dùng CHUNG một bộ đếm,
        // khách làm xong 6 trang bài sẽ bị chặn ở form). Quá giới hạn thì quay lại trang trước, báo lỗi tiếng Việt.
        $tooMany = fn (string $field) => fn () => back()->withInput()->withErrors([
            $field => setting('throttle_error', 'Bạn vừa gửi quá nhiều lần. Vui lòng đợi 1 phút rồi thử lại.'),
        ]);
        // Nhân viên có quyền "mở bài làm tại văn phòng" đang đăng nhập: không giới hạn (nhiều khách làm liên tiếp trên một máy, Thầy yêu cầu 04/12/2026).
        $limit = fn (int $perMinute, ?string $field = null) => function (Request $request) use ($perMinute, $field, $tooMany) {
            if (OfficeMode::staff($request)) {
                return Limit::none();
            }
            $rule = Limit::perMinute($perMinute)->by($request->ip());

            return $field === null ? $rule : $rule->response($tooMany($field));
        };
        RateLimiter::for('quiz-start', $limit(10));
        RateLimiter::for('quiz-page', $limit(30, 'answers'));
        RateLimiter::for('report-form', $limit(5, 'form'));
        RateLimiter::for('report-code', $limit(10, 'code'));
        RateLimiter::for('track', $limit(60));
        RateLimiter::for('report-view', $limit(30));
        RateLimiter::for('report-resend', $limit(5, 'code'));
    }
}
