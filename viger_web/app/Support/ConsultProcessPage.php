<?php

namespace App\Support;

/**
 * Nội dung trang Quy trình tư vấn: các key trong bảng settings (group "consult_process")
 * cùng giá trị mặc định (dùng khi chưa cấu hình trong admin).
 */
class ConsultProcessPage extends SiteContent
{
    public const DEFAULTS = [
        // Banner đầu trang
        'consult_process_hero_pretitle' => 'Hướng nghiệp trước – Du học sau',
        'consult_process_hero_title' => 'QUY TRÌNH TƯ VẤN TOÀN DIỆN DU HỌC ĐỨC CÙNG VIGER EDU',
        'consult_process_hero_description' => 'Từ định hướng đến nhập học và phát triển nghề nghiệp tại Đức.',
        'consult_process_hero_image' => null, // null => ảnh mặc định bên dưới
        'consult_process_hero_links' => [
            ['label' => 'Đánh giá Holland miễn phí', 'url' => 'https://holland.viger.edu.vn/'],
            ['label' => 'Khóa luyện TestAS', 'url' => '/tu-van/luyen-testas'],
            ['label' => 'Đăng ký tư vấn', 'url' => '/lien-he'],
        ],

        // Quy trình: bước 01, hai lộ trình (bước 02–06), các bước chung 07–09
        'consult_process_steps_pretitle' => '✨ Quy trình tư vấn',
        'consult_process_steps_title' => '09 bước từ định hướng đến phát triển nghề nghiệp tại Đức',
        'consult_process_intake' => [
            [
                'title' => 'Tiếp nhận & tư vấn ban đầu',
                'items' => [
                    'Lắng nghe mục tiêu, nguyện vọng và bối cảnh cá nhân',
                    'Tư vấn tổng quan về hệ thống giáo dục và cơ hội tại Đức',
                    'Đề xuất lộ trình phù hợp: Đại học (Bachelor) hoặc Thạc sĩ (Master)',
                ],
                'link_label' => 'Đăng ký tư vấn ngay',
                'link_url' => '/lien-he',
            ],
        ],
        'consult_process_pathways' => [
            [
                'title' => 'Lộ trình du học Đại học Đức',
                'subtitle' => 'Bachelor Pathway',
                'audience' => 'Dành cho học sinh lớp 11, 12 hoặc sinh viên năm 1, 2 Đại học',
                'slogan' => 'Discover. Prepare. Grow.',
                'steps' => [
                    ['title' => 'Khám phá bản thân & hướng nghiệp', 'items' => ['Làm trắc nghiệm Holland Code miễn phí', 'Phân tích kết quả RIASEC, kết hợp SCCT & Work Values', 'Định hướng nhóm ngành và lộ trình học phù hợp'], 'link_label' => 'Đánh giá Holland miễn phí tại: holland.viger.edu.vn', 'link_url' => 'https://holland.viger.edu.vn/'],
                    ['title' => 'Đánh giá năng lực toàn diện', 'items' => ['Đánh giá học lực, tư duy học thuật và khả năng tự học', 'Kiểm tra trình độ ngoại ngữ (Anh/Đức)', 'Xác định mức độ sẵn sàng cho du học']],
                    ['title' => 'Chuẩn bị năng lực học thuật', 'items' => ['Lộ trình ngoại ngữ (IELTS/ tiếng Đức) phù hợp mục tiêu', 'Huấn luyện TestAS chuyên sâu tại VIGER EDU', 'Rèn luyện tư duy, giải đề và thi thử đánh giá kết quả'], 'link_label' => 'Tìm hiểu khóa luyện TestAS: viger.edu.vn/tu-van/luyen-testas', 'link_url' => '/tu-van/luyen-testas'],
                    ['title' => 'Hoàn thiện hồ sơ & APS', 'items' => ['Hướng dẫn chuẩn bị hồ sơ APS (diện Đại học)', 'Ôn tập và luyện phỏng vấn APS', 'Theo dõi kết quả và tư vấn bước tiếp theo']],
                    ['title' => 'Chọn trường & ứng tuyển', 'items' => ['Tư vấn ngành, trường, khu vực học tập phù hợp', 'Hoàn thiện hồ sơ và nộp ứng tuyển (uni-assist/ trường)', 'Theo dõi phản hồi và hỗ trợ đến khi có thư mời nhập học']],
                ],
            ],
            [
                'title' => 'Lộ trình du học Thạc sĩ Đức',
                'subtitle' => "Master's Pathway",
                'audience' => 'Dành cho người đã tốt nghiệp Đại học (tại Việt Nam hoặc quốc tế)',
                'slogan' => 'Specialise. Advance. Transform.',
                'steps' => [
                    ['title' => 'Phân tích hồ sơ & mục tiêu nghề nghiệp', 'items' => ['Rà soát bằng cấp, bảng điểm, học phần (ECTS)', 'Đánh giá kinh nghiệm, dự án, thực tập, kỹ năng', 'Làm rõ mục tiêu nghề nghiệp và hướng chuyên môn']],
                    ['title' => 'Đánh giá khoảng trống năng lực', 'items' => ['Phân tích khoảng trống về kiến thức, kỹ năng, ngoại ngữ', 'Xác định yêu cầu tuyển sinh của ngành/chương trình', 'Xây dựng kế hoạch bổ sung và nâng cao năng lực']],
                    ['title' => 'Lựa chọn hướng chuyên môn', 'items' => ['Chuyên sâu (Deepen) – Mở rộng (Extend) – Chuyển hướng (Transition)', 'Đối chiếu nền tảng học thuật với yêu cầu chương trình Master', 'Tư vấn ngành gắn với xu hướng nghề nghiệp tại Đức & EU']],
                    ['title' => 'APS sau Đại học & hồ sơ ứng tuyển', 'items' => ['Hướng dẫn hồ sơ APS (diện Thạc sĩ) và phỏng vấn (nếu áp dụng)', 'Chuẩn bị CV, Motivation Letter, thư giới thiệu', 'Đối chiếu học phần, chuẩn bị hồ sơ ứng tuyển']],
                    ['title' => 'Chọn chương trình Master & ứng tuyển', 'items' => ['Xây dựng danh sách chương trình phù hợp', 'Liên hệ, trao đổi với trường và bộ phận tuyển sinh', 'Theo dõi tiến trình và nhận thư mời nhập học']],
                ],
            ],
        ],
        'consult_process_steps' => [
            ['title' => 'Xin visa & chuẩn bị sang Đức', 'items' => ['Hướng dẫn hồ sơ xin visa du học', 'Tư vấn tài chính, bảo hiểm, nhà ở', 'Chuẩn bị hành trang học tập và sinh hoạt']],
            ['title' => 'Hòa nhập & thích ứng tại Đức', 'items' => ['Hỗ trợ 90 ngày đầu tại Đức', 'Phương pháp học tập hiệu quả', 'Hòa nhập văn hóa và cuộc sống']],
            ['title' => 'Phát triển học tập & nghề nghiệp dài hạn', 'items' => ['Định hướng nghiên cứu, thực tập và luận văn', 'Kết nối doanh nghiệp, cơ hội việc làm', 'Tư vấn lộ trình ở lại làm việc sau tốt nghiệp']],
        ],

        // Giá trị khi đồng hành
        'consult_process_services_pretitle' => '✨ Giá trị khi đồng hành cùng VIGER EDU',
        'consult_process_services_title' => 'Hướng nghiệp trước – Du học sau',
        'consult_process_services_description' => 'Định hướng nghề nghiệp khoa học, lộ trình cá nhân hóa rõ ràng, đội ngũ chuyên gia am hiểu giáo dục Đức và sự đồng hành toàn diện, dài hạn.',
        'consult_process_services' => [
            ['title' => 'Lộ trình cá nhân', 'body' => 'Lộ trình cá nhân hóa rõ ràng, phù hợp mục tiêu của từng bạn.', 'icon' => 'target'],
            ['title' => 'Chuyên gia', 'body' => 'Đội ngũ chuyên gia am hiểu hệ thống giáo dục Đức.', 'icon' => 'users'],
            ['title' => 'Hỗ trợ thủ tục', 'body' => 'Hỗ trợ thủ tục toàn diện, minh bạch.', 'icon' => 'layers'],
            ['title' => 'Đồng hành dài hạn', 'body' => 'Đồng hành từ chuẩn bị đến sau nhập học.', 'icon' => 'infinity'],
        ],
    ];

    public const JSON_KEYS = ['consult_process_hero_links', 'consult_process_intake', 'consult_process_pathways', 'consult_process_steps', 'consult_process_services'];

    /** Trường cần dịch trong mỗi mục của các danh sách (icon, đường dẫn dùng chung). */
    public const TRANSLATABLE_ITEM_FIELDS = [
        'consult_process_hero_links' => ['label'],
        'consult_process_intake' => ['title', 'items', 'link_label'],
        'consult_process_pathways' => ['title', 'subtitle', 'audience', 'slogan', 'steps'],
        'consult_process_steps' => ['title', 'items'],
        'consult_process_services' => ['title', 'body'],
    ];

    /** Bản tiếng Anh mặc định. */
    public const TRANSLATIONS = [
        'en' => [
            'consult_process_hero_pretitle' => 'Career guidance first – Study abroad next',
            'consult_process_hero_title' => 'CONSULTING PROCESS: STUDY IN GERMANY WITH VIGER EDU',
            'consult_process_hero_description' => 'From career orientation to university admission and long-term development.',
            'consult_process_hero_links' => [
                ['label' => 'Free Holland Code assessment'],
                ['label' => 'TestAS training programme'],
                ['label' => 'Book a consultation'],
            ],

            'consult_process_steps_pretitle' => '✨ Consulting process',
            'consult_process_steps_title' => '9 steps from career orientation to a career in Germany',
            'consult_process_intake' => [
                [
                    'title' => 'Initial consultation & needs assessment',
                    'items' => [
                        'Understand your goals, interests and background',
                        "Overview of Germany's education system and opportunities",
                        'Recommend a suitable pathway: Bachelor or Master',
                    ],
                    'link_label' => 'Book a consultation now',
                ],
            ],
            'consult_process_pathways' => [
                [
                    'title' => 'Bachelor Pathway',
                    'subtitle' => 'Study in Germany – Bachelor',
                    'audience' => 'For high school students (Grades 11–12) or university students (Year 1–2)',
                    'slogan' => 'Discover. Prepare. Grow.',
                    'steps' => [
                        ['title' => 'Self-discovery & career orientation', 'items' => ['Take the Holland Code (RIASEC) test – Free', 'Analyse results with SCCT & Work Values', 'Identify suitable fields and study directions'], 'link_label' => 'Free Holland Code Test: holland.viger.edu.vn', 'link_url' => 'https://holland.viger.edu.vn/'],
                        ['title' => 'Comprehensive capability assessment', 'items' => ['Evaluate academic performance and learning ability', 'Check language proficiency (English/German)', 'Determine your readiness for study in Germany']],
                        ['title' => 'Academic preparation & TestAS', 'items' => ['Language roadmap (IELTS / German)', "Join VIGER EDU's TestAS training programme", 'Develop academic thinking and problem-solving skills'], 'link_label' => 'TestAS Training Programme: viger.edu.vn/tu-van/luyen-testas', 'link_url' => '/tu-van/luyen-testas'],
                        ['title' => 'Application preparation & APS', 'items' => ['Guidance on APS application (Bachelor)', 'Prepare and practise for the APS interview (if applicable)', 'Track your application and next steps']],
                        ['title' => 'University selection & application', 'items' => ['Match suitable universities and study programmes', 'Complete and submit applications (uni-assist / directly)', 'Follow up on results and admission letters']],
                    ],
                ],
                [
                    'title' => "Master's Pathway",
                    'subtitle' => "Study in Germany – Master's",
                    'audience' => 'For university graduates (from Vietnam or internationally)',
                    'slogan' => 'Specialise. Advance. Transform.',
                    'steps' => [
                        ['title' => 'Profile analysis & career goals', 'items' => ['Review your degree, transcript and academic background', 'Assess work experience, projects and competencies', 'Clarify your career goals and specialisation needs']],
                        ['title' => 'Competency gap analysis', 'items' => ['Identify gaps in knowledge, skills and language', 'Review admission requirements of target programmes', 'Build a plan to bridge the gaps']],
                        ['title' => 'Choose your specialisation strategy', 'items' => ['Deepen: specialise in your current field', 'Extend: combine with new technologies or skills', 'Transition: move to a new but related field', "Select suitable Master's programmes in Germany & the EU"]],
                        ['title' => 'APS (for Master, if applicable) & application', 'items' => ["Guidance on APS for Master's (when required)", 'Prepare CV, Motivation Letter and academic documents', 'Translate and verify certificates, then submit applications']],
                        ['title' => 'Programme selection & application', 'items' => ["Shortlist Master's programmes that fit your profile", 'Communicate with universities and admissions offices', 'Follow up on application status and admission offers']],
                    ],
                ],
            ],
            'consult_process_steps' => [
                ['title' => 'Visa & pre-departure preparation', 'items' => ['Guidance on student visa application', 'Financial planning, health insurance and housing', 'Prepare for study, daily life and integration']],
                ['title' => 'Settlement & adaptation in Germany', 'items' => ['Support during the first 90 days in Germany', 'Effective study methods and time management', 'Cultural adaptation and everyday life in Germany']],
                ['title' => 'Academic & career development', 'items' => ['Research, internships and thesis guidance', 'Connect with companies and job opportunities', 'Plan your career pathway in Germany and the EU']],
            ],

            'consult_process_services_pretitle' => '✨ The value you receive with VIGER EDU',
            'consult_process_services_title' => 'Career guidance first – Study abroad next',
            'consult_process_services_description' => 'Career orientation, a personalised study pathway, German education experts and comprehensive long-term support.',
            'consult_process_services' => [
                ['title' => 'A personalised study plan', 'body' => 'A clear pathway built around your own goals.'],
                ['title' => 'Experienced experts', 'body' => 'Guidance from experts who know the German education system.'],
                ['title' => 'Step-by-step support', 'body' => 'Support at every step, from application to arrival.'],
                ['title' => 'Long-term support', 'body' => 'Long-term academic and career support.'],
            ],
        ],
    ];

    public const DEFAULT_HERO_IMAGE = 'https://images.unsplash.com/photo-1523240795612-9a054b0db644?auto=format&fit=crop&w=1600&q=80';

    /** Biểu tượng cho thẻ dịch vụ: key => [nhãn, thuộc tính d của <path> (heroicons outline 24px)]. */
    public const ICONS = [
        'book' => ['Sách / Ngành học', 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253'],
        'document' => ['Hồ sơ / Giấy tờ', 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
        'globe' => ['Quả địa cầu / Visa', 'M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
        'users' => ['Nhóm người / Hỗ trợ', 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z'],
        'academic' => ['Mũ tốt nghiệp', 'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14zm-4 6v-7.5l4-2.222'],
        'chat' => ['Trò chuyện / Tư vấn', 'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z'],
        'money' => ['Tài chính', 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
        'home' => ['Nhà ở', 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
        'plane' => ['Máy bay / Bay', 'M12 19l9 2-9-18-9 18 9-2zm0 0v-8'],
        'language' => ['Ngôn ngữ', 'M3 5h12M9 3v2m1.048 9.5A18.022 18.022 0 016.412 9m6.088 9h7M11 21l5-10 5 10M12.751 5C11.783 10.77 8.07 15.61 3 18.129'],
        'target' => ['Mục tiêu', 'M12 21a9 9 0 100-18 9 9 0 000 18zm0-4a5 5 0 100-10 5 5 0 000 10zm0-4a1 1 0 100-2 1 1 0 000 2z'],
        'layers' => ['Các lớp / Thủ tục', 'M12 3l9 5-9 5-9-5 9-5zm-9 9l9 5 9-5M3 16l9 5 9-5'],
        'infinity' => ['Vô cực / Dài hạn', 'M18.178 8c5.096 0 5.096 8 0 8-5.095 0-7.133-8-12.739-8-4.585 0-4.585 8 0 8 5.606 0 7.644-8 12.74-8z'],
        'check' => ['Dấu tích / Hoàn thành', 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
    ];

    /** Danh sách cho Select trong admin: key => nhãn. */
    public static function iconOptions(): array
    {
        return array_map(fn (array $icon) => $icon[0], self::ICONS);
    }

    /** Thuộc tính d của <path> theo key (key lạ => biểu tượng mặc định). */
    public static function iconPath(?string $key): string
    {
        return (self::ICONS[$key] ?? self::ICONS['check'])[1];
    }
}
