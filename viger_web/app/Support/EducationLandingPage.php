<?php

namespace App\Support;

use App\Models\Page;
use App\Models\Setting;

/**
 * Nội dung trang Giáo dục tại Đức (/giao-duc-tai-duc, bản tiếng Anh /study-in-germany...):
 * các key trong bảng settings (group "education_landing") cùng giá trị mặc định.
 * Mặc định = nội dung trong lang/{locale}/education.php. Trước khi lưu ở trang quản trị này,
 * tiêu đề / mô tả / nội dung / ảnh banner của bản ghi Trang tĩnh "giao-duc-tai-duc" (nếu có) vẫn được dùng.
 * Banner của các trang con (Tổng quan, Hệ thống giáo dục...) quản trị riêng ở App\Support\EducationPages.
 */
class EducationLandingPage extends SiteContent
{
    public const DEFAULTS = [
        // Tiêu đề tab trình duyệt
        'edu_landing_page_title' => 'Giáo dục tại Đức',

        // Banner đầu trang
        'edu_landing_hero_pretitle' => 'Khám Phá Châu Âu',
        'edu_landing_hero_title' => 'GIÁO DỤC TẠI ĐỨC',
        'edu_landing_hero_description' => 'Nền giáo dục đẳng cấp thế giới, miễn 100% học phí tại trường công lập và cơ hội định cư làm việc rộng mở tại trái tim của Châu Âu.',
        'edu_landing_hero_image' => null, // null => ảnh mặc định bên dưới

        // Khối tổng quan
        'edu_landing_overview_label' => 'LÝ DO CHỌN ĐỨC',
        'edu_landing_overview_heading' => 'Điểm Đến Học Thuật Tuyệt Vời Nhất Thế Giới',
        'edu_landing_overview_description' => "Đức không chỉ là một cường quốc về kinh tế và công nghiệp, mà còn là một trong những điểm đến du học hấp dẫn nhất trên toàn cầu dành cho sinh viên quốc tế. Sự kết hợp hoàn hảo giữa chất lượng giảng dạy xuất sắc và đời sống văn hóa phong phú biến nơi đây thành \"miền đất hứa\" cho những người trẻ.\n\nBằng cấp từ các trường đại học tại Đức được công nhận trên toàn thế giới, mang lại cho bạn lợi thế cạnh tranh vô cùng lớn trên thị trường lao động toàn cầu.",
        'edu_landing_overview_image' => null,
        'edu_landing_overview_image_alt' => 'Trường đại học Đức',

        // Các ưu điểm nổi bật
        'edu_landing_features_heading' => 'Tại Sao Sinh Viên Yêu Thích Nước Đức?',
        'edu_landing_features_description' => 'Những đặc quyền chỉ có tại hệ thống giáo dục Đức dành riêng cho sinh viên quốc tế.',
        'edu_landing_features' => [
            ['title' => 'Hệ Thống Giáo Dục Lâu Đời', 'body' => 'Các trường đại học (Uni) và Đại học Ứng dụng (FH) của Đức nổi tiếng với phương pháp giảng dạy mang tính thực tiễn cao, tập trung đào tạo kiến thức chuyên sâu và tư duy phản biện.', 'icon' => 'academic'],
            ['title' => 'Miễn Phí 100% Học Phí', 'body' => 'Hầu hết các trường đại học công lập tại Đức không thu học phí đối với sinh viên quốc tế, bạn chỉ cần đóng một khoản phí hành chính (Semesterbeitrag) rất nhỏ mỗi học kỳ.', 'icon' => 'info'],
            ['title' => 'Nghiên Cứu và Ứng Dụng', 'body' => 'Sinh viên được khuyến khích tham gia các dự án nghiên cứu ngay từ sớm. Các phòng thí nghiệm và thư viện tại Đức luôn được trang bị những công nghệ tiên tiến nhất.', 'icon' => 'layers'],
            ['title' => 'Cơ Hội Nghề Nghiệp', 'body' => 'Đức cho phép sinh viên quốc tế ở lại đến 18 tháng sau khi tốt nghiệp để tìm việc. Các khối ngành Kỹ thuật, Công nghệ, Y tế luôn khát nhân lực với mức lương khởi điểm cực kỳ hấp dẫn.', 'icon' => 'briefcase'],
        ],
    ];

    public const JSON_KEYS = ['edu_landing_features'];

    /** Trường cần dịch trong mỗi thẻ ưu điểm (biểu tượng dùng chung). */
    public const TRANSLATABLE_ITEM_FIELDS = [
        'edu_landing_features' => ['title', 'body'],
    ];

    /** Bản tiếng Anh mặc định (= nội dung tiếng Anh đang hiển thị trước đây). */
    public const TRANSLATIONS = [
        'en' => [
            'edu_landing_page_title' => 'Study in Germany',
            'edu_landing_hero_pretitle' => 'Discover Europe',
            'edu_landing_hero_title' => 'STUDY IN GERMANY',
            'edu_landing_hero_description' => 'World-class education, tuition-free at public universities, and broad opportunities to live and work in the heart of Europe.',
            'edu_landing_overview_label' => 'WHY GERMANY',
            'edu_landing_overview_heading' => 'The World\'s Most Rewarding Academic Destination',
            'edu_landing_overview_description' => "Germany is not only an economic and industrial powerhouse, but also one of the most attractive study destinations in the world for international students. The perfect combination of excellent teaching and a rich cultural life makes it a \"promised land\" for young people.\n\nDegrees from German universities are recognized worldwide, giving you a major competitive advantage on the global job market.",
            'edu_landing_overview_image_alt' => 'German university',
            'edu_landing_features_heading' => 'Why Do Students Love Germany?',
            'edu_landing_features_description' => 'Unique benefits the German education system offers international students.',
            'edu_landing_features' => [
                ['title' => 'A Long-Standing Education System', 'body' => 'German universities (Uni) and Universities of Applied Sciences (FH) are renowned for highly practical teaching that focuses on in-depth knowledge and critical thinking.'],
                ['title' => '100% Tuition-Free', 'body' => 'Most public universities in Germany charge no tuition fees for international students — you only pay a small administrative fee (Semesterbeitrag) each semester.'],
                ['title' => 'Research and Application', 'body' => 'Students are encouraged to join research projects early on. Laboratories and libraries in Germany are always equipped with the latest technology.'],
                ['title' => 'Career Opportunities', 'body' => 'Germany allows international students to stay for up to 18 months after graduation to look for work. Engineering, technology and healthcare are in constant need of talent, with very attractive starting salaries.'],
            ],
        ],
    ];

    public const DEFAULT_HERO_IMAGE = 'https://images.unsplash.com/photo-1541339907198-e08756dedf3f?auto=format&fit=crop&w=1600&q=80';

    public const DEFAULT_OVERVIEW_IMAGE = 'https://images.unsplash.com/photo-1599940824399-b87987ceb72a?auto=format&fit=crop&w=800&q=80';

    /** Biểu tượng thẻ ưu điểm: key => [nhãn, phần bên trong thẻ <svg> (lucide, stroke 2)]. */
    public const ICONS = [
        'academic' => ['Mũ tốt nghiệp', '<path d="M22 10v6M2 10l10-5 10 5-10 5z"></path><path d="M6 12v5c3 3 9 3 12 0v-5"></path>'],
        'info' => ['Thông tin', '<circle cx="12" cy="12" r="10"></circle><path d="M12 16v-4"></path><path d="M12 8h.01"></path>'],
        'layers' => ['Nhiều lớp / Nghiên cứu', '<polygon points="12 2 2 7 12 12 22 7 12 2"></polygon><polyline points="2 17 12 22 22 17"></polyline><polyline points="2 12 12 17 22 12"></polyline>'],
        'briefcase' => ['Cặp / Nghề nghiệp', '<rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path>'],
        'money' => ['Tài chính', '<circle cx="12" cy="12" r="10"></circle><path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"></path><path d="M12 18V6"></path>'],
        'globe' => ['Quả địa cầu', '<circle cx="12" cy="12" r="10"></circle><path d="M2 12h20"></path><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>'],
        'book' => ['Sách', '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>'],
        'home' => ['Nhà ở', '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline>'],
        'check' => ['Dấu tích', '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline>'],
    ];

    /** @return array<string, string> key => nhãn, cho Select trong admin */
    public static function iconOptions(): array
    {
        return array_map(fn (array $icon) => $icon[0], self::ICONS);
    }

    /** Phần bên trong thẻ <svg> theo key (key lạ => dấu tích). */
    public static function iconSvg(?string $key): string
    {
        return (self::ICONS[$key] ?? self::ICONS['check'])[1];
    }

    /** Key => trường của bản ghi Trang tĩnh "giao-duc-tai-duc" dùng tạm khi admin chưa lưu key đó. */
    public const LEGACY_PAGE_FIELDS = [
        'edu_landing_hero_title' => 'title',
        'edu_landing_hero_description' => 'subtitle',
        'edu_landing_overview_description' => 'content',
    ];

    public const LEGACY_PAGE_SLUG = 'giao-duc-tai-duc';

    public static function get(string $key, ?string $locale = null): mixed
    {
        $locale ??= app()->getLocale();

        if (isset(self::LEGACY_PAGE_FIELDS[$key]) && ! static::isSaved($key, $locale)) {
            $legacy = static::legacyPageText(self::LEGACY_PAGE_FIELDS[$key], $locale);

            if (filled($legacy)) {
                return $legacy;
            }
        }

        return parent::get($key, $locale);
    }

    /** Ảnh banner: ảnh tải lên ở trang quản trị > ảnh của bản ghi Trang tĩnh > ảnh mặc định. */
    public static function heroImageUrl(): ?string
    {
        $stored = Setting::get('edu_landing_hero_image');

        if (blank($stored)) {
            $stored = static::legacyPage()?->banner_image;
        }

        return static::imageUrl($stored, self::DEFAULT_HERO_IMAGE);
    }

    /** Admin đã lưu key này cho ngôn ngữ $locale chưa. */
    protected static function isSaved(string $key, string $locale): bool
    {
        $settingKey = $locale === static::primaryLocale() ? $key : static::translationKey($key, $locale);

        return filled(Setting::get($settingKey));
    }

    protected static function legacyPage(): ?Page
    {
        return once(function () {
            try {
                return Page::where('slug', self::LEGACY_PAGE_SLUG)->first();
            } catch (\Throwable) {
                return null;
            }
        });
    }

    /** Chữ của bản ghi Trang tĩnh theo đúng ngôn ngữ (không lấy bản tiếng Việt cho trang tiếng Anh). HTML => văn bản, mỗi đoạn cách một dòng trống. */
    protected static function legacyPageText(string $field, string $locale): ?string
    {
        $value = static::legacyPage()?->getTranslation($field, $locale, false);

        if (blank($value)) {
            return null;
        }

        if ($field === 'content') {
            $value = preg_replace('#</(p|div|h[1-6]|li)>#i', "\n\n", (string) $value);
            $value = preg_replace('#<br\s*/?>#i', "\n", $value);
            $value = trim(html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5));
            $value = preg_replace("/\n{3,}/", "\n\n", $value);
        }

        return filled($value) ? $value : null;
    }

    /** Tách văn bản thành các đoạn (ngăn cách bởi dòng trống). */
    public static function paragraphs(?string $text): array
    {
        return array_values(array_filter(
            array_map('trim', preg_split('/\R\s*\R/u', (string) $text)),
            'filled',
        ));
    }
}
