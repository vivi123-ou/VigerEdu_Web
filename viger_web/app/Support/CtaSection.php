<?php

namespace App\Support;

/**
 * Khối kêu gọi hành động cuối trang, dùng chung cho mọi trang có khối này
 * (Trang chủ, Giới thiệu, Quy trình tư vấn, Chương trình học, Blog, Giáo dục tại Đức).
 * Quản trị ở Admin > Khối kêu gọi cuối trang; giao diện ở resources/views/partials/cta-section.blade.php.
 */
class CtaSection extends SiteContent
{
    public const GROUP = 'cta';

    public const DEFAULTS = [
        'cta_pretitle' => '✨ Bắt đầu hành trình của riêng bạn',
        'cta_title' => 'Khởi đầu hành trình chinh phục tương lai',
        'cta_description' => 'Liên hệ với chúng tôi ngay hôm nay để được tư vấn lộ trình học tập và sự nghiệp vững chắc tại nước ngoài.',
        'cta_button_text' => 'Bắt đầu ngay',
        'cta_button_url' => '/lien-he',

        // Banner ảnh bên dưới khối, mặc định link tới trang trắc nghiệm Holland
        'cta_banner_image' => null, // null => banner dựng sẵn bằng chữ
        'cta_banner_url' => null, // null => config('crm.holland_url')
        'cta_banner_alt' => 'Trắc nghiệm Holland – khám phá ngành nghề phù hợp với bạn',
    ];

    /** Key ảnh upload (lưu dạng image, không dịch). */
    public const IMAGE_KEYS = ['cta_banner_image'];

    public const TRANSLATIONS = [
        'en' => [
            'cta_pretitle' => '✨ Start your own journey',
            'cta_title' => 'Begin your journey toward the future',
            'cta_description' => 'Contact us today for guidance on a solid study and career pathway abroad.',
            'cta_button_text' => 'Get started',
            'cta_banner_alt' => 'Holland test – discover the careers that suit you',
        ],
    ];

    /** Link của banner: admin nhập => dùng, trống => trang Holland chính thức. */
    public static function bannerUrl(): string
    {
        return static::get('cta_banner_url') ?: (string) config('crm.holland_url');
    }

    public static function bannerImageUrl(): ?string
    {
        return static::imageUrl(static::get('cta_banner_image'));
    }
}
