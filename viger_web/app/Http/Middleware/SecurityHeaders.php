<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header bảo mật cho mọi trang (cùng cách làm với viger_holland):
 * chống nhúng trang vào web lạ (clickjacking), chống trình duyệt đoán sai loại file,
 * không gửi đường dẫn đầy đủ sang web khác, tắt camera / micro / vị trí,
 * bắt buộc HTTPS (HSTS) khi đang chạy HTTPS; bỏ header lộ phiên bản PHP.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $headers = $response->headers;

        if (function_exists('header_remove')) {
            header_remove('X-Powered-By');
        }
        $headers->remove('X-Powered-By');

        if (! str_contains((string) $headers->get('Content-Security-Policy'), 'frame-ancestors')) {
            $headers->set('X-Frame-Options', 'SAMEORIGIN', false);
        }
        $headers->set('X-Content-Type-Options', 'nosniff', false);
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin', false);
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()', false);
        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains', false);
        }

        return $response;
    }
}
