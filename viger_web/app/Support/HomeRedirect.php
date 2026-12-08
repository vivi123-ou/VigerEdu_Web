<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Chuyển hướng trang chủ theo chiến dịch: khi bật, gõ viger.edu.vn sẽ sang địa chỉ admin đặt
 * (VD trang trắc nghiệm Holland). Chỉ áp dụng cho đúng trang "/"; các trang khác và /admin vẫn bình thường.
 * Xem trang chủ thật khi đang bật: thêm ?xem-trang-chu=1.
 */
class HomeRedirect
{
    public const ENABLED_KEY = 'home_redirect_enabled';

    public const URL_KEY = 'home_redirect_url';

    public const BYPASS_QUERY = 'xem-trang-chu';

    /** Địa chỉ cần chuyển tới, hoặc null nếu đang tắt / chưa đặt địa chỉ hợp lệ. */
    public static function target(): ?string
    {
        if (! filter_var(Setting::get(self::ENABLED_KEY), FILTER_VALIDATE_BOOLEAN)) {
            return null;
        }

        $url = trim((string) Setting::get(self::URL_KEY));

        return self::isValidTarget($url) ? $url : null;
    }

    /** Link đầy đủ http(s):// hoặc đường dẫn trong site bắt đầu bằng "/" (không phải chính "/"). */
    public static function isValidTarget(string $url): bool
    {
        if (preg_match('#^https?://#i', $url)) {
            return filter_var($url, FILTER_VALIDATE_URL) !== false;
        }

        return str_starts_with($url, '/') && ! str_starts_with($url, '//') && strlen(rtrim(strtok($url, '?#'), '/')) > 0;
    }
}
