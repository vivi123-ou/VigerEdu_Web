<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Đổi link http:// thành https:// khi site chạy HTTPS (config app.force_https),
 * để ảnh nhập bằng link đầy đủ không gây lỗi mixed content.
 */
class SecureUrl
{
    public static function upgrade(?string $url): ?string
    {
        if ($url === null || ! config('app.force_https') || ! Str::startsWith($url, 'http://')) {
            return $url;
        }

        return 'https://'.Str::after($url, 'http://');
    }
}
