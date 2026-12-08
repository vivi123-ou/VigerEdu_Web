<?php

namespace App\Support;

/**
 * Nội dung trang Tư vấn du học (/tu-van, bản tiếng Anh /consulting):
 * các key trong bảng settings (group "consult_landing") cùng giá trị mặc định.
 * Mặc định = nội dung trước đây trong lang/{locale}/consult.php.
 */
class ConsultLandingPage extends SiteContent
{
    public const DEFAULTS = [
        'consult_landing_page_title' => 'Tư vấn Du học',

        // Banner đầu trang
        'consult_landing_hero_pretitle' => 'Chương trình Đại học & Cao học',
        'consult_landing_hero_title' => 'TƯ VẤN DU HỌC',
        'consult_landing_hero_description' => 'Khởi đầu hành trình học thuật tại Đức với sự đồng hành sát sao từ chuyên gia. Chúng tôi giúp bạn định hướng ngành nghề, chuẩn bị hồ sơ và xin Visa với tỷ lệ đỗ cao nhất.',
        'consult_landing_hero_image' => null,

        // Lộ trình các bước
        'consult_landing_steps_heading' => 'Lộ trình đồng hành cùng VIGER EDU',
        'consult_landing_steps_description' => 'Quy trình làm việc chuyên nghiệp, minh bạch giúp bạn hoàn thành giấc mơ du học Đức một cách dễ dàng và nhanh chóng nhất.',
        'consult_landing_steps' => [
            ['title' => 'Định hướng & Đánh giá', 'body' => 'Đánh giá năng lực học tập, tiếng Đức và tài chính. Tư vấn chọn ngành, chọn trường (Uni/FH/Studienkolleg) phù hợp nhất với nguyện vọng.', 'icon' => 'book'],
            ['title' => 'Hoàn thiện Hồ sơ', 'body' => 'Hỗ trợ dịch thuật, công chứng, thẩm tra APS, thi TestAS. Chuẩn bị Motivation Letter (Thư động lực) và CV chuẩn form Đức.', 'icon' => 'document'],
            ['title' => 'Xin Zu & Tài chính', 'body' => 'Gửi hồ sơ xin giấy gọi nhập học (Zulassung) tới các trường qua Uni-Assist. Hỗ trợ mở tài khoản phong tỏa (Sperrkonto) nhanh chóng.', 'icon' => 'building'],
            ['title' => 'Visa & Xuất cảnh', 'body' => 'Luyện phỏng vấn Visa trực tiếp với chuyên gia. Hỗ trợ đặt vé máy bay, tìm nhà ở và đưa đón tại sân bay Đức.', 'icon' => 'globe'],
        ],

        // Điều kiện
        'consult_landing_requirements_heading' => 'Điều kiện du học hệ Đại học',
        'consult_landing_requirements_image' => null,
        'consult_landing_requirements_image_alt' => 'Sinh viên',
        'consult_landing_requirements' => [
            ['title' => 'Học vấn & Kỳ thi Tốt nghiệp THPT', 'body' => 'Thi đỗ kỳ thi Tốt nghiệp THPT Quốc gia với tổng điểm 6 môn (Toán, Văn, Ngoại ngữ và 3 môn tổ hợp) đạt từ 36 điểm trở lên. Không môn nào dưới 4, và có ít nhất 4 môn đạt từ 6 trở lên.'],
            ['title' => 'Trúng tuyển Đại học tại Việt Nam', 'body' => 'Đã trúng tuyển vào hệ Đào tạo Đại học Chính quy tại một Trường Đại học Việt Nam được công nhận (theo xếp hạng H+ trên Anabin).'],
            ['title' => 'Ngoại ngữ (Tiếng Đức / Tiếng Anh)', 'body' => 'Chứng chỉ tiếng Đức B1/B2 (Goethe, ÖSD, Telc) hoặc IELTS 6.0+ (nếu học chương trình tiếng Anh). Chứng chỉ TestAS và chứng nhận thẩm tra APS.'],
        ],
    ];

    public const JSON_KEYS = ['consult_landing_steps', 'consult_landing_requirements'];

    public const TRANSLATABLE_ITEM_FIELDS = [
        'consult_landing_steps' => ['title', 'body'],
        'consult_landing_requirements' => ['title', 'body'],
    ];

    public const TRANSLATIONS = [
        'en' => [
            'consult_landing_page_title' => 'Study Abroad Consulting',
            'consult_landing_hero_pretitle' => 'Bachelor & Master Programs',
            'consult_landing_hero_title' => 'STUDY ABROAD CONSULTING',
            'consult_landing_hero_description' => 'Begin your academic journey in Germany with close guidance from experts. We help you choose your field of study, prepare your application and apply for your visa with the highest success rate.',
            'consult_landing_steps_heading' => 'Your journey with VIGER EDU',
            'consult_landing_steps_description' => 'A professional, transparent process that makes your dream of studying in Germany come true as easily and quickly as possible.',
            'consult_landing_steps' => [
                ['title' => 'Guidance & Assessment', 'body' => 'Assessment of your academic ability, German level and finances. Advice on choosing the field of study and university (Uni/FH/Studienkolleg) that best fits your goals.'],
                ['title' => 'Application Preparation', 'body' => 'Support with translation, notarization, APS verification and the TestAS exam. Preparation of your Motivation Letter and a German-style CV.'],
                ['title' => 'Admission & Finances', 'body' => 'Submitting applications for admission (Zulassung) to universities via Uni-Assist. Fast support with opening a blocked account (Sperrkonto).'],
                ['title' => 'Visa & Departure', 'body' => 'One-on-one visa interview practice with experts. Help with booking flights, finding accommodation and airport pickup in Germany.'],
            ],
            'consult_landing_requirements_heading' => 'Requirements for Bachelor Studies',
            'consult_landing_requirements_image_alt' => 'Students',
            'consult_landing_requirements' => [
                ['title' => 'Education & High School Graduation Exam', 'body' => 'Pass the Vietnamese National High School Graduation Exam with a total of at least 36 points across 6 subjects (Math, Literature, Foreign Language and 3 combination subjects). No subject below 4, and at least 4 subjects scoring 6 or higher.'],
                ['title' => 'University Admission in Vietnam', 'body' => 'Admitted to a full-time undergraduate program at a recognized Vietnamese university (rated H+ on Anabin).'],
                ['title' => 'Language (German / English)', 'body' => 'A German certificate at B1/B2 level (Goethe, ÖSD, Telc) or IELTS 6.0+ (for English-taught programs). TestAS certificate and APS verification certificate.'],
            ],
        ],
    ];

    public const DEFAULT_HERO_IMAGE = 'https://images.unsplash.com/photo-1523240795612-9a054b0db644?auto=format&fit=crop&w=1600&q=80';

    public const DEFAULT_REQUIREMENTS_IMAGE = 'https://images.unsplash.com/photo-1523240795612-9a054b0db644?auto=format&fit=crop&w=1000&q=80';

    /** Biểu tượng các bước (heroicons outline, thuộc tính d của <path>): key => [nhãn, d]. */
    public const ICONS = [
        'book' => ['Sách / Định hướng', 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253'],
        'document' => ['Hồ sơ', 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
        'building' => ['Trường học', 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4'],
        'globe' => ['Quả địa cầu / Xuất cảnh', 'M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
        'chat' => ['Trò chuyện / Tư vấn', 'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z'],
        'money' => ['Tài chính', 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
        'check' => ['Dấu tích', 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
    ];

    /** @return array<string, string> */
    public static function iconOptions(): array
    {
        return array_map(fn (array $icon) => $icon[0], self::ICONS);
    }

    public static function iconPath(?string $key): string
    {
        return (self::ICONS[$key] ?? self::ICONS['check'])[1];
    }
}
