<?php

namespace App\Support;

/**
 * Nội dung trang tĩnh Chương trình học (/chuong-trinh-hoc, /study-programs):
 * các key trong bảng settings (group "study_programs") cùng giá trị mặc định.
 * Quản trị ở Nội dung Website › Trang tĩnh › Chương trình học.
 */
class StudyProgramsPage extends SiteContent
{
    private const IMG = '/images/study-programs/';

    public const DEFAULTS = [
        // Banner đầu trang
        'sp_hero_eyebrow' => 'Đa Dạng Lựa Chọn',
        'sp_hero_title' => 'CHƯƠNG TRÌNH ĐÀO TẠO',
        'sp_hero_description' => 'Dù bạn vừa tốt nghiệp THPT, muốn nâng cao bằng cấp hay học nghề có lương, hệ thống giáo dục Đức luôn có một lộ trình hoàn hảo dành riêng cho bạn.',
        'sp_hero_image' => null, // null => ảnh mặc định

        // Năm hướng khám phá
        'sp_explore_title' => 'Năm hướng khám phá chương trình học',
        'sp_explore_description' => 'Tìm hiểu hệ thống đào tạo và lựa chọn chương trình phù hợp với mục tiêu của bạn.',
        'sp_tiles' => [
            ['title' => 'Đại học theo 16 bang', 'subtitle' => 'Universities across 16 Federal States', 'body' => 'Khám phá các trường đại học, thế mạnh đào tạo, môi trường nghiên cứu và hệ sinh thái kinh tế tại từng bang.', 'link_label' => 'Khám phá ngay', 'link_url' => '/blog?category=28', 'image' => self::IMG.'tile-1.webp', 'icon' => 'map'],
            ['title' => 'Khám phá nhóm ngành', 'subtitle' => 'Explore Fields of Study', 'body' => 'Tìm hiểu đặc điểm nghề nghiệp, môi trường làm việc, năng lực chuyên môn và triển vọng phát triển của bảy nhóm ngành.', 'link_label' => 'Khám phá ngay', 'link_url' => '/chuong-trinh-hoc/kham-pha-nhom-nganh', 'image' => self::IMG.'tile-2.webp', 'icon' => 'compass'],
            ['title' => 'Chương trình Cử nhân', 'subtitle' => 'Bachelor’s Programmes', 'body' => 'Khám phá các lựa chọn đào tạo nền tảng, điều kiện tuyển sinh và hướng phát triển nghề nghiệp.', 'link_label' => 'Khám phá ngay', 'link_url' => '/blog?category=30', 'image' => self::IMG.'tile-3.webp', 'icon' => 'academic'],
            ['title' => 'Chương trình Thạc sĩ', 'subtitle' => 'Master’s Programmes', 'body' => 'Tìm hiểu các hướng chuyên sâu, nghiên cứu, liên ngành và phát triển năng lực nghề nghiệp quốc tế.', 'link_label' => 'Khám phá ngay', 'link_url' => '/blog?category=31', 'image' => self::IMG.'tile-4.webp', 'icon' => 'book'],
            ['title' => 'Chương trình theo ngôn ngữ', 'subtitle' => 'Programmes by Language', 'body' => 'Tìm hiểu chương trình giảng dạy bằng tiếng Đức hoặc tiếng Anh và yêu cầu ngoại ngữ tương ứng.', 'link_label' => 'Khám phá ngay', 'link_url' => '/blog?category=32', 'image' => self::IMG.'tile-5.webp', 'icon' => 'language'],
        ],

        // So sánh chương trình
        'sp_compare_title' => 'So sánh chương trình học',
        'sp_compare_description' => 'Đối chiếu các lựa chọn đào tạo theo những tiêu chí quan trọng đối với mục tiêu học tập và nghề nghiệp.',
        'sp_compare_button' => 'Tìm hiểu và so sánh',
        'sp_compare_url' => '/blog?category=33',
        'sp_criteria' => [
            ['label' => 'Bậc đào tạo'], ['label' => 'Ngành học'], ['label' => 'Bang và trường'],
            ['label' => 'Ngôn ngữ'], ['label' => 'Điều kiện tuyển sinh'], ['label' => 'Chi phí học tập'],
        ],

        // Từ khám phá đến lựa chọn
        'sp_journey_title' => 'Từ khám phá đến lựa chọn',
        'sp_journey_description' => 'VIGER EDU đồng hành cùng bạn trong từng bước xây dựng lộ trình du học Đức.',
        'sp_journey_image' => null,
        'sp_journey_steps' => [
            ['label' => 'Khám phá bản thân', 'icon' => 'map'],
            ['label' => 'Tìm hiểu ngành nghề', 'icon' => 'compass'],
            ['label' => 'Lựa chọn chương trình', 'icon' => 'academic'],
            ['label' => 'Lựa chọn trường đại học', 'icon' => 'book'],
            ['label' => 'Xây dựng lộ trình du học', 'icon' => 'language'],
        ],

        // Bắt đầu từ sự thấu hiểu bản thân
        'sp_consult_title' => 'Bắt đầu từ sự thấu hiểu bản thân',
        'sp_consult_description' => 'Mỗi người có một xuất phát điểm, sở thích và mục tiêu nghề nghiệp khác nhau. Hãy khám phá bản thân và xây dựng lộ trình phù hợp.',
        'sp_consult_image' => null,
        'sp_services' => [
            ['title' => 'Holland Code miễn phí', 'body' => 'Khám phá sở thích nghề nghiệp.', 'link_label' => 'Thực hiện ngay', 'link_url' => 'https://holland.viger.edu.vn/', 'icon' => 'compass'],
            ['title' => 'Huấn luyện TestAS', 'body' => 'Chuẩn bị năng lực học thuật cho ứng viên Cử nhân phù hợp.', 'link_label' => 'Tìm hiểu khóa học', 'link_url' => '/tu-van/luyen-testas', 'icon' => 'book'],
            ['title' => 'Tư vấn lộ trình cá nhân hóa', 'body' => 'Định hướng ngành học, chương trình và trường đại học.', 'link_label' => 'Tìm hiểu quy trình', 'link_url' => '/tu-van/quy-trinh-tu-van', 'icon' => 'map'],
        ],
        'sp_consult_button' => 'Đăng ký tư vấn cùng VIGER EDU',
        'sp_consult_url' => '/lien-he',
    ];

    public const JSON_KEYS = ['sp_tiles', 'sp_criteria', 'sp_journey_steps', 'sp_services'];

    /** Trường cần dịch trong mỗi mục (ảnh, đường dẫn, biểu tượng dùng chung). */
    public const TRANSLATABLE_ITEM_FIELDS = [
        'sp_tiles' => ['title', 'subtitle', 'body', 'link_label'],
        'sp_criteria' => ['label'],
        'sp_journey_steps' => ['label'],
        'sp_services' => ['title', 'body', 'link_label'],
    ];

    public const TRANSLATIONS = [
        'en' => [
            'sp_hero_eyebrow' => 'A Wide Range of Options',
            'sp_hero_title' => 'STUDY PROGRAMS',
            'sp_hero_description' => 'Whether you have just finished high school, want to earn a higher degree or prefer paid vocational training, the German education system has the perfect pathway for you.',
            'sp_explore_title' => 'Five ways to explore study programmes',
            'sp_explore_description' => 'Discover the higher education system and choose a programme aligned with your goals.',
            'sp_tiles' => [
                ['title' => 'Universities by Federal State', 'subtitle' => 'Universities across 16 Federal States', 'body' => 'Explore universities, academic strengths, research environments and economic ecosystems across Germany’s federal states.', 'link_label' => 'Explore now'],
                ['title' => 'Explore Fields of Study', 'subtitle' => '', 'body' => 'Discover career characteristics, working environments, professional competencies and future prospects across seven major fields of study.', 'link_label' => 'Explore now'],
                ['title' => 'Bachelor’s Programmes', 'subtitle' => '', 'body' => 'Explore foundational degree options, admission requirements and career development pathways.', 'link_label' => 'Explore now'],
                ['title' => 'Master’s Programmes', 'subtitle' => '', 'body' => 'Explore specialist, research-oriented and interdisciplinary pathways to develop international professional competencies.', 'link_label' => 'Explore now'],
                ['title' => 'Programmes by Language', 'subtitle' => '', 'body' => 'Discover German-taught and English-taught programmes and their respective language requirements.', 'link_label' => 'Explore now'],
            ],
            'sp_compare_title' => 'Compare Study Programmes',
            'sp_compare_description' => 'Compare study options against criteria that matter to your academic and career goals.',
            'sp_compare_button' => 'Explore and compare',
            'sp_criteria' => [
                ['label' => 'Degree level'], ['label' => 'Field of study'], ['label' => 'Federal state and university'],
                ['label' => 'Language of instruction'], ['label' => 'Admission requirements'], ['label' => 'Study costs'],
            ],
            'sp_journey_title' => 'From exploration to informed choices',
            'sp_journey_description' => 'VIGER EDU supports you at every stage of planning your studies in Germany.',
            'sp_journey_steps' => [
                ['label' => 'Discover yourself'], ['label' => 'Explore careers and disciplines'], ['label' => 'Choose a study programme'],
                ['label' => 'Choose a university'], ['label' => 'Plan your study abroad pathway'],
            ],
            'sp_consult_title' => 'Start by understanding yourself',
            'sp_consult_description' => 'Everyone has a different starting point, interests and career goals. Discover your strengths and develop a pathway that suits you.',
            'sp_services' => [
                ['title' => 'Free Holland Code Assessment', 'body' => 'Explore your career interests.', 'link_label' => 'Take the assessment'],
                ['title' => 'TestAS Preparation', 'body' => 'Develop academic readiness for relevant bachelor’s applicants.', 'link_label' => 'Explore preparation courses'],
                ['title' => 'Personalised Study Guidance', 'body' => 'Guidance on fields of study, degree programmes and universities.', 'link_label' => 'Explore our counselling process'],
            ],
            'sp_consult_button' => 'Book a consultation with VIGER EDU',
        ],
    ];

    public const DEFAULT_IMAGES = [
        'sp_hero_image' => 'https://images.unsplash.com/photo-1541339907198-e08756dedf3f?auto=format&fit=crop&w=1600&q=80',
        'sp_journey_image' => self::IMG.'journey.jpg',
        'sp_consult_image' => self::IMG.'consult.jpg',
    ];

    public const IMAGE_KEYS = ['sp_hero_image', 'sp_journey_image', 'sp_consult_image'];

    /** Biểu tượng (lấy từ file thiết kế): key => [nhãn, các thuộc tính d của <path>, có vòng tròn]. */
    public const ICONS = [
        'map' => ['Bản đồ', ['M3 6l6-3 6 3 6-3v15l-6 3-6-3-6 3zM9 3v15M15 6v15']],
        'compass' => ['La bàn', ['m16 8-3 5-5 3 3-5z'], true],
        'academic' => ['Mũ tốt nghiệp', ['m2 9 10-5 10 5-10 5zM6 11v6q6 5 12 0v-6M22 9v8']],
        'book' => ['Sách', ['M12 5v16M3 4q5-2 9 1 4-3 9-1v15q-5-2-9 2-4-4-9-2z']],
        'language' => ['Ngôn ngữ', ['M3 4h12v10H8l-5 4zM16 9h5v11l-4-3h-5', 'm6 11 3-5 3 5M7 9h4']],
    ];

    public static function iconOptions(): array
    {
        return array_map(fn (array $icon) => $icon[0], self::ICONS);
    }

    public static function icon(?string $key): array
    {
        return self::ICONS[$key] ?? self::ICONS['map'];
    }

    /** Đường dẫn trong site (/...) => bản theo ngôn ngữ, giữ ?query; địa chỉ ngoài giữ nguyên. */
    public static function link(?string $url): string
    {
        $url = (string) $url;

        if (! str_starts_with($url, '/')) {
            return $url;
        }

        [$path, $query] = array_pad(explode('?', $url, 2), 2, null);

        return localized_url($path).($query !== null ? '?'.$query : '');
    }
}
