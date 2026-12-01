<?php

namespace App\Support;

use App\Models\Post;
use Illuminate\Support\Str;

/**
 * Đường dẫn theo ngôn ngữ: tiếng Việt không có tiền tố (/ve-chung-toi),
 * tiếng Anh có tiền tố /en và slug tiếng Anh (/en/about-us).
 *
 * Bảng SEGMENTS là nguồn duy nhất: dùng để khai báo route, dịch link trong view/admin
 * và tìm trang tương ứng khi bấm nút chuyển ngôn ngữ.
 */
class LocalizedUrl
{
    /**
     * Đoạn đường dẫn tiếng Việt => tiếng Anh. Đoạn không có ở đây (slug bài viết...) giữ nguyên.
     *
     * @var array<string, string>
     */
    public const SEGMENTS = [
        've-chung-toi' => 'about-us',
        'giao-duc-tai-duc' => 'study-in-germany',
        'tong-quan' => 'overview',
        'he-thong-giao-duc' => 'education-system',
        'nghien-cuu-va-ung-dung' => 'research-and-applied-sciences',
        'chi-phi-va-co-hoi' => 'costs-and-opportunities',
        'co-hoi-nghe-nghiep' => 'career-opportunities',
        'tu-van' => 'consulting',
        'quy-trinh-tu-van' => 'consulting-process',
        'du-hoc-dai-hoc' => 'bachelor-studies',
        'du-hoc-thac-si' => 'master-studies',
        'chuong-trinh-hoc' => 'study-programs',
        'blog' => 'articles',
        'hieu-ve-duc' => 'understanding-germany',
        'cuoc-song-o-duc' => 'life-in-germany',
        'lien-he' => 'contact',
        'bai-viet' => 'posts',
        'trang' => 'pages',
    ];

    public static function primaryLocale(): string
    {
        return config('app.supported_locales')[0];
    }

    /** Tiền tố URL của ngôn ngữ: bỏ tiền tố /en, dùng slug riêng cho từng ngôn ngữ. */
    public static function prefix(string $locale): string
    {
        return '';
    }

    /**
     * Đường dẫn route (không tiền tố) của ngôn ngữ $locale từ đường dẫn tiếng Việt.
     * Vd. path('/giao-duc-tai-duc/tong-quan', 'en') => '/study-in-germany/overview'.
     */
    public static function path(string $vietnamesePath, string $locale): string
    {
        if ($locale === static::primaryLocale()) {
            return '/' . ltrim($vietnamesePath, '/');
        }

        $segments = array_map(
            fn(string $segment) => static::SEGMENTS[$segment] ?? $segment,
            array_filter(explode('/', trim($vietnamesePath, '/')), 'strlen'),
        );

        return '/' . implode('/', $segments);
    }

    /**
     * URL đầy đủ theo ngôn ngữ (mặc định: ngôn ngữ đang chọn) từ đường dẫn tiếng Việt.
     * Link ngoài (http, mailto:, tel:, #...) và link đã có tiền tố ngôn ngữ giữ nguyên.
     */
    public static function to(?string $path, ?string $locale = null): string
    {
        $path = (string) $path;
        $locale ??= app()->getLocale();

        $internalPath = static::internalPath($path);

        if ($internalPath === null) {
            return $path;
        }

        [$pathOnly, $suffix] = static::splitSuffix($internalPath);

        // Đã là đường dẫn tiếng Anh (vd. admin nhập /contact) => giữ nguyên
        if (static::localeOfPath($pathOnly) !== static::primaryLocale()) {
            return url($pathOnly) . $suffix;
        }

        $localized = static::path($pathOnly, $locale);

        return url(trim($localized, '/') ?: '/') . $suffix;
    }

    /** Ngôn ngữ của một đường dẫn dựa theo slug trong SEGMENTS; trang chủ "/" lấy theo locale hiện tại. */
    public static function localeOfPath(string $path): string
    {
        $segments = array_values(array_filter(explode('/', trim($path, '/')), 'strlen'));

        if ($segments === []) {
            return app()->getLocale();
        }

        // Hỗ trợ ngược các đường dẫn cũ còn tiền tố /en/...
        if ($segments[0] === 'en') {
            return 'en';
        }

        $englishSegments = array_flip(array_values(static::SEGMENTS));

        foreach ($segments as $segment) {
            if (isset($englishSegments[$segment])) {
                return 'en';
            }
            if (isset(static::SEGMENTS[$segment])) {
                return static::primaryLocale();
            }
        }

        return static::primaryLocale();
    }

    /**
     * URL của trang hiện tại ở ngôn ngữ $locale (cho nút chuyển ngôn ngữ).
     * Vd. /study-in-germany/overview?page=2 => /giao-duc-tai-duc/tong-quan?page=2.
     */
    public static function switchTo(string $locale, ?string $currentUrl = null): string
    {
        $internalPath = static::internalPath($currentUrl ?? request()->getRequestUri()) ?? '/';
        [$pathOnly, $suffix] = static::splitSuffix($internalPath);

        // Trang chủ "/" dùng chung URL cho cả 2 ngôn ngữ => đi qua /lang/{locale} để đổi session
        if ($pathOnly === '/') {
            return route('switch.language', ['locale' => $locale]).$suffix;
        }

        $vietnamesePath = static::toVietnamesePath($pathOnly);

        // Chi tiết bài viết: chuyển sang đúng slug của ngôn ngữ đích (slug_en hoặc slug)
        if (Str::startsWith($vietnamesePath, '/bai-viet/')) {
            $postSlug = Str::after($vietnamesePath, '/bai-viet/');
            $post = Post::findByUrlSlug($postSlug);

            if ($post) {
                $vietnamesePath = '/bai-viet/'.$post->urlSlug($locale);
            }
        }

        return static::to($vietnamesePath, $locale).$suffix;
    }

    /** Đưa đường dẫn của bất kỳ ngôn ngữ nào về đường dẫn tiếng Việt (dịch ngược slug). */
    public static function toVietnamesePath(string $path): string
    {
        $segments = array_values(array_filter(explode('/', trim($path, '/')), 'strlen'));

        if (($segments[0] ?? null) === 'en') {
            $segments = array_slice($segments, 1);
        }

        $reverse = array_flip(static::SEGMENTS);
        $segments = array_map(fn(string $segment) => $reverse[$segment] ?? $segment, $segments);

        return '/' . implode('/', $segments);
    }

    /**
     * Phần đường dẫn trong website (kèm query/hash) của link, null nếu là link ngoài.
     * Nhận cả URL đầy đủ của chính website (vd. từ url(...) / route(...)).
     */
    private static function internalPath(string $url): ?string
    {
        if ($url === '' || Str::startsWith($url, ['#', 'mailto:', 'tel:', 'javascript:', '//'])) {
            return null;
        }

        if (Str::startsWith($url, ['http://', 'https://'])) {
            $appUrl = url('/');

            if (! Str::startsWith($url, $appUrl)) {
                return null;
            }

            $url = Str::after($url, $appUrl);
        }

        return '/' . ltrim($url, '/');
    }

    /** @return array{0: string, 1: string} [đường dẫn, phần ?query#hash] */
    private static function splitSuffix(string $path): array
    {
        $position = strcspn($path, '?#');

        return [substr($path, 0, $position) ?: '/', substr($path, $position)];
    }
}
