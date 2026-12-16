<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Lọc HTML do người quản trị nhập (nội dung bài viết, trang tĩnh) trước khi in ra trang.
 * Giữ thẻ định dạng thông thường (đoạn, tiêu đề, danh sách, bảng, ảnh, link, class/style);
 * bỏ <script>, thuộc tính on*, link javascript:, iframe/object/form... để nhân sự không chèn mã chạy
 * được trên trình duyệt người xem (vd. chiếm phiên đăng nhập của tài khoản chính).
 */
class SafeHtml
{
    private static ?HtmlSanitizer $sanitizer = null;

    public static function clean(?string $html): string
    {
        if (blank($html)) {
            return '';
        }

        return self::sanitizer()->sanitize((string) $html);
    }

    private static function sanitizer(): HtmlSanitizer
    {
        return self::$sanitizer ??= new HtmlSanitizer(
            (new HtmlSanitizerConfig)
                ->allowSafeElements()
                ->allowRelativeLinks()
                ->allowRelativeMedias()
                ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
                ->allowMediaSchemes(['http', 'https', 'data'])
                ->allowAttribute('class', '*')
                ->allowAttribute('style', '*')
                ->allowAttribute('id', '*')
                ->allowAttribute('target', 'a')
                ->allowAttribute('rel', 'a')
                ->allowAttribute('srcset', 'img')
                ->allowAttribute('sizes', 'img')
                ->allowAttribute('loading', 'img')
                ->allowAttribute('colspan', ['td', 'th'])
                ->allowAttribute('rowspan', ['td', 'th'])
                ->withMaxInputLength(2_000_000)
        );
    }
}
