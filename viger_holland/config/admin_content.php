<?php

use App\Modules\Assessment\Support\ReportLayout;
use App\Modules\Respondent\Support\CounselorReport;

/*
|--------------------------------------------------------------------------
| Các trang "Nội dung trang" trong admin (giai đoạn 3c)
|--------------------------------------------------------------------------
|
| Mỗi trang là một danh sách ô, giá trị lưu trong bảng `settings` (khóa = 'key').
| Thêm ô mới: thêm một dòng ở đây, không phải sửa controller hay view admin.
|
| type: text | textarea | rich (trình soạn thảo, lọc HTML khi lưu) | image (thư viện ảnh) | color | font
|       | url | email | links (danh sách link: chữ + địa chỉ) | domains (mỗi dòng một tên miền)
|       | number (min, max, unit) | toggle | choice (chọn một trong 'options' => [giá trị => chữ hiện])
| preview: trang khách dùng cho nút "Xem trước" (home, embed). Trang kết quả, email: làm lại ở GĐ3.
|
*/

return [
    'intro' => [
        'title' => 'Trang giới thiệu – Banner',
        'menu' => 'intro',
        'group' => 'intro',
        'preview' => 'home',
        'sections' => [
            'Banner' => [
                ['key' => 'intro_eyebrow', 'label' => 'Dòng chữ nhỏ trên tiêu đề', 'type' => 'text', 'hint' => 'Ví dụ: Trắc nghiệm hướng nghiệp Holland.'],
                ['key' => 'intro_title', 'label' => 'Tiêu đề lớn', 'type' => 'text', 'required' => true],
                ['key' => 'intro_title_accent', 'label' => 'Phần cuối tiêu đề (chữ nghiêng màu đỏ)', 'type' => 'text', 'hint' => 'Ví dụ: du học Đức? Để trống nếu không cần.'],
                ['key' => 'intro_subtitle', 'label' => 'Đoạn giới thiệu', 'type' => 'textarea', 'hint' => '2–3 câu, nói bài test giúp gì cho người đọc. Gõ {so_cau} để tự hiện số câu của đề (theo "Cấu hình đề thi").'],
                ['key' => 'intro_benefit_1', 'label' => 'Lợi ích 1', 'type' => 'text', 'hint' => 'Hiện kèm dấu tick. Để trống để ẩn.'],
                ['key' => 'intro_benefit_2', 'label' => 'Lợi ích 2', 'type' => 'text'],
                ['key' => 'intro_benefit_3', 'label' => 'Lợi ích 3', 'type' => 'text'],
                ['key' => 'intro_button_text', 'label' => 'Chữ trên nút bắt đầu', 'type' => 'text', 'required' => true],
                ['key' => 'intro_button_note', 'label' => 'Dòng chữ nhỏ dưới nút', 'type' => 'text'],
            ],
            'Khung ảnh bên phải tiêu đề' => [
                ['key' => 'banner_image', 'label' => 'Ảnh trong khung', 'type' => 'image', 'hint' => 'Mặc định là ảnh John L. Holland. Đổi ảnh khác bất cứ lúc nào. Để trống thì hiện "Báo cáo mẫu" (phần dưới).'],
                ['key' => 'banner_image_mobile', 'label' => 'Ảnh riêng cho điện thoại', 'type' => 'image', 'hint' => 'Không bắt buộc. Để trống = dùng ảnh trên.'],
                ['key' => 'banner_image_width', 'label' => 'Độ rộng khung', 'type' => 'number', 'min' => 30, 'max' => 100, 'unit' => '%', 'hint' => 'So với nửa bên phải của banner. 100% = rộng hết cỡ.'],
                ['key' => 'banner_image_ratio', 'label' => 'Tỉ lệ khung', 'type' => 'choice', 'options' => [
                    'auto' => 'Theo ảnh gốc (không cắt)', '1/1' => 'Vuông 1:1', '4/5' => 'Đứng 4:5 (hợp ảnh chân dung)', '3/4' => 'Đứng 3:4', '4/3' => 'Ngang 4:3', '16/9' => 'Ngang 16:9',
                ]],
                ['key' => 'banner_image_fit', 'label' => 'Ảnh khác tỉ lệ khung thì', 'type' => 'choice', 'options' => [
                    'cover' => 'Lấp đầy khung (cắt bớt mép ảnh)', 'contain' => 'Hiện trọn ảnh (có thể dư khoảng trống)',
                ]],
                ['key' => 'banner_image_focus', 'label' => 'Khi cắt, giữ phần nào của ảnh', 'type' => 'choice', 'options' => [
                    'top' => 'Phía trên (hợp ảnh chân dung)', 'center' => 'Chính giữa', 'bottom' => 'Phía dưới',
                ]],
                ['key' => 'banner_image_align', 'label' => 'Vị trí khung', 'type' => 'choice', 'options' => [
                    'center' => 'Giữa', 'left' => 'Sát trái', 'right' => 'Sát phải',
                ]],
                ['key' => 'banner_image_radius', 'label' => 'Bo góc khung', 'type' => 'number', 'min' => 0, 'max' => 60, 'unit' => 'px', 'hint' => '0 = góc vuông.'],
                ['key' => 'banner_image_frame', 'label' => 'Viền vàng và bóng đổ quanh khung', 'type' => 'toggle'],
                ['key' => 'banner_image_caption', 'label' => 'Chú thích (chữ viết tay)', 'type' => 'text', 'max' => 60, 'hint' => 'Ví dụ: John L. Holland. Font chữ viết tay đổi ở "Thương hiệu & liên hệ". Để trống để ẩn.'],
                ['key' => 'banner_image_caption_sub', 'label' => 'Dòng nhỏ dưới chú thích', 'type' => 'text', 'max' => 120, 'hint' => 'Ví dụ: 1919 – 2008, cha đẻ lý thuyết mật mã Holland.'],
                ['key' => 'banner_image_credit', 'label' => 'Nguồn ảnh', 'type' => 'text', 'max' => 120, 'hint' => 'Ghi nguồn khi ảnh lấy từ nơi khác (ví dụ: Ảnh: Wikimedia Commons). Để trống để ẩn.'],
            ],
            'Báo cáo mẫu (chỉ hiện khi khung ảnh để trống)' => [
                ['key' => 'intro_sample_label', 'label' => 'Dòng chữ trên khung', 'type' => 'text'],
                ['key' => 'intro_sample_code', 'label' => 'Mã Holland làm ví dụ', 'type' => 'text', 'hint' => '2 chữ, ví dụ IS. Tên nhóm và ngành tự lấy từ danh mục.'],
                ['key' => 'intro_sample_text', 'label' => 'Câu giải thích mẫu', 'type' => 'textarea'],
                ['key' => 'intro_sample_majors_heading', 'label' => 'Tiêu đề phần ngành', 'type' => 'text'],
            ],
        ],
    ],

    'embed' => [
        'title' => 'Khung nhúng viger.edu.vn',
        'menu' => 'embed',
        'group' => 'embed',
        'preview' => 'embed',
        'sections' => [
            'Nội dung khối' => [
                ['key' => 'embed_title', 'label' => 'Tiêu đề', 'type' => 'text', 'required' => true],
                ['key' => 'embed_subtitle', 'label' => 'Mô tả ngắn', 'type' => 'textarea'],
                ['key' => 'embed_image', 'label' => 'Ảnh', 'type' => 'image', 'hint' => 'Không bắt buộc. Nên rộng khoảng 800px.'],
                ['key' => 'embed_button_text', 'label' => 'Chữ trên nút', 'type' => 'text', 'required' => true],
            ],
            'Web nào được hiện ô này' => [
                ['key' => 'embed_allowed_domains', 'label' => 'Địa chỉ web được hiện ô giới thiệu', 'type' => 'domains', 'hint' => 'Mỗi dòng một địa chỉ, ví dụ https://viger.edu.vn. Web khác chép mã về cũng không hiện được (chống giả mạo).'],
            ],
        ],
    ],

    'report' => [
        'title' => 'Chữ trên báo cáo & email',
        'menu' => 'report-pages',
        'group' => 'report',
        'sections' => [
            'Trang làm bài' => [
                ['key' => 'quiz_legend_title', 'label' => 'Tiêu đề ô chú thích số sao', 'type' => 'text'],
                ['key' => 'quiz_missing_text', 'label' => 'Chữ cạnh câu chưa chọn', 'type' => 'text', 'hint' => 'Ví dụ: Chưa chọn câu trả lời.'],
                ['key' => 'quiz_missing_alert', 'label' => 'Lời nhắc khi còn câu chưa chọn', 'type' => 'textarea'],
                ['key' => 'quiz_prev_text', 'label' => 'Chữ nút quay lại', 'type' => 'text', 'required' => true],
                ['key' => 'quiz_next_text', 'label' => 'Chữ nút sang trang sau', 'type' => 'text', 'required' => true],
                ['key' => 'quiz_finish_text', 'label' => 'Chữ nút ở trang cuối', 'type' => 'text', 'required' => true],
            ],
            'Kết quả sơ lược' => [
                ['key' => 'result_kicker', 'label' => 'Dòng chữ nhỏ trên mã Holland', 'type' => 'text'],
                ['key' => 'result_majors_heading', 'label' => 'Tiêu đề phần ngành', 'type' => 'text'],
                ['key' => 'result_pair_label', 'label' => 'Nhãn của ngành nền của cặp mã', 'type' => 'text', 'hint' => 'Ví dụ: Gợi ý chính. Dùng cả ở báo cáo đầy đủ.'],
                ['key' => 'result_more_heading', 'label' => 'Tiêu đề phần "Báo cáo đầy đủ giúp bạn hiểu"', 'type' => 'text'],
                ['key' => 'result_more_1', 'label' => 'Ý 1', 'type' => 'text', 'hint' => 'Để trống để ẩn.'],
                ['key' => 'result_more_2', 'label' => 'Ý 2', 'type' => 'text'],
                ['key' => 'result_more_3', 'label' => 'Ý 3', 'type' => 'text'],
                ['key' => 'result_more_4', 'label' => 'Ý 4', 'type' => 'text'],
                ['key' => 'result_button_text', 'label' => 'Chữ nút xem báo cáo đầy đủ', 'type' => 'text', 'required' => true],
                ['key' => 'office_form_note', 'label' => 'Ghi chú cho nhân viên khi làm bài tại văn phòng', 'type' => 'textarea', 'max' => 300,
                    'hint' => 'Chỉ nhân viên đang đăng nhập thấy, ở đầu form thông tin của lượt làm bài tại văn phòng.'],
                ['key' => 'result_note', 'label' => 'Câu "chỉ mang tính tham khảo" dưới kết quả', 'type' => 'textarea', 'max' => 300, 'hint' => 'Để trống để ẩn.'],
            ],
            'Form thông tin' => [
                ['key' => 'report_form_title', 'label' => 'Tiêu đề form', 'type' => 'text', 'required' => true],
                ['key' => 'report_form_button', 'label' => 'Chữ nút gửi form', 'type' => 'text', 'required' => true],
                ['key' => 'report_consent_text', 'label' => 'Câu đồng ý dưới nút', 'type' => 'textarea', 'hint' => 'Khách bấm nút là đồng ý; đúng câu khách thấy được lưu lại và gửi sang CRM. Để trống thì CRM không nhận khách (hợp đồng bắt buộc có đồng ý).'],
                ['key' => 'report_privacy_url', 'label' => 'Link chính sách bảo mật', 'type' => 'url', 'hint' => 'Có link thì cụm "chính sách bảo mật" trong câu đồng ý thành link mở trang này.'],
                ['key' => 'report_consent_version', 'label' => 'Mã phiên bản câu đồng ý', 'type' => 'text', 'hint' => 'Ví dụ: dieu-khoan-2026-11. Đổi câu đồng ý thì đổi mã này.'],
                ['key' => 'report_bot_error', 'label' => 'Báo lỗi khi kiểm tra chống bot không qua', 'type' => 'text'],
            ],
            'Mã xác nhận' => [
                ['key' => 'otp_title', 'label' => 'Tiêu đề trang nhập mã', 'type' => 'text', 'required' => true],
                ['key' => 'otp_sent_text', 'label' => 'Câu báo đã gửi mã', 'type' => 'text', 'hint' => 'Giữ {email}: tự thay bằng email đã che bớt.', 'vars' => ['{email}' => 'email đã che bớt']],
                ['key' => 'otp_spam_hint', 'label' => 'Nhắc xem thư rác', 'type' => 'text'],
                ['key' => 'otp_button', 'label' => 'Chữ nút xem báo cáo', 'type' => 'text', 'required' => true],
                ['key' => 'otp_resend_text', 'label' => 'Chữ nút gửi lại mã', 'type' => 'text', 'required' => true],
                ['key' => 'otp_edit_email', 'label' => 'Chữ link sửa email', 'type' => 'text', 'required' => true],
                ['key' => 'otp_wrong', 'label' => 'Báo mã sai', 'type' => 'text', 'hint' => 'Giữ {so_lan}: số lần còn được thử.', 'vars' => ['{so_lan}' => 'số lần còn được thử']],
                ['key' => 'otp_expired', 'label' => 'Báo mã hết hạn', 'type' => 'text'],
                ['key' => 'otp_locked', 'label' => 'Báo bị khóa do nhập sai nhiều lần', 'type' => 'text', 'hint' => 'Giữ {phut}: số phút phải chờ.'],
                ['key' => 'otp_format_error', 'label' => 'Báo nhập thiếu số', 'type' => 'text'],
                ['key' => 'otp_wait_error', 'label' => 'Báo phải chờ mới gửi lại được', 'type' => 'text', 'hint' => 'Giữ {giay}: số giây còn phải chờ.'],
                ['key' => 'otp_hourly_error', 'label' => 'Báo yêu cầu quá nhiều mã', 'type' => 'text'],
                ['key' => 'otp_send_error', 'label' => 'Báo không gửi được email', 'type' => 'text'],
                ['key' => 'otp_resent', 'label' => 'Báo đã gửi mã mới', 'type' => 'text'],
            ],
            'Email gửi mã' => [
                ['key' => 'otp_email_subject', 'label' => 'Tiêu đề email', 'type' => 'text', 'required' => true, 'hint' => 'Giữ {ma}: tự thay bằng mã 6 số.', 'vars' => ['{ma}' => 'mã 6 số']],
                ['key' => 'otp_email_intro', 'label' => 'Câu mở đầu', 'type' => 'text'],
                ['key' => 'otp_email_expiry', 'label' => 'Câu báo thời hạn của mã', 'type' => 'text', 'hint' => 'Giữ {phut}: số phút mã còn hiệu lực.'],
                ['key' => 'otp_email_ignore', 'label' => 'Câu cuối email', 'type' => 'text'],
            ],
            'Báo cáo đã đóng' => [
                ['key' => 'report_closed_title', 'label' => 'Tiêu đề', 'type' => 'text', 'required' => true],
                ['key' => 'report_closed_text', 'label' => 'Lời giải thích', 'type' => 'textarea'],
                ['key' => 'report_closed_button', 'label' => 'Chữ nút làm bài lại', 'type' => 'text', 'required' => true],
            ],
        ],
    ],

    'report_layout' => [
        'title' => 'Mẫu báo cáo khách hàng',
        'menu' => 'report-layout',
        'group' => 'report',
        'preview' => 'report',
        'sections' => [
            'Các phần của báo cáo (kéo ⋮⋮ để đổi thứ tự)' => [
                ['key' => 'report_sections', 'label' => 'Thứ tự, tên, bật / tắt từng phần', 'type' => 'sections',
                    'options' => array_map(fn (array $s) => $s[0], ReportLayout::SECTIONS),
                    'hint' => 'Số 01, 02… tự đánh lại theo các phần đang hiện. Để trống tiêu đề thì dùng tiêu đề mặc định. Áp dụng cho báo cáo trên web, bản PDF và email.'],
            ],
            'Trang bìa (không ghi họ tên)' => [
                ['key' => 'report_cover_title', 'label' => 'Tiêu đề bìa', 'type' => 'text', 'max' => 80],
                ['key' => 'report_cover_subtitle', 'label' => 'Dòng dưới tiêu đề', 'type' => 'text', 'max' => 100],
                ['key' => 'report_cover_code_label', 'label' => 'Chữ trước mã Holland', 'type' => 'text', 'max' => 40],
            ],
            'Giới thiệu Holland (trước kết quả)' => [
                ['key' => 'report_intro_kicker', 'label' => 'Dòng chữ nhỏ trên tiêu đề', 'type' => 'text', 'max' => 60],
                ['key' => 'report_intro_body', 'label' => 'Nội dung giới thiệu', 'type' => 'rich', 'max' => 6000, 'hint' => 'Mặc định là đoạn của Thầy. Sơ đồ 6 nhóm tự chèn sau đoạn thứ 2.'],
                ['key' => 'report_intro_diagram', 'label' => 'Hiện sơ đồ 6 nhóm RIASEC', 'type' => 'toggle', 'default' => '1'],
                ['key' => 'report_intro_diagram_caption', 'label' => 'Chú thích dưới sơ đồ', 'type' => 'text', 'max' => 100],
                ['key' => 'report_intro_portrait', 'label' => 'Ảnh chân dung John L. Holland', 'type' => 'image', 'hint' => 'Không bắt buộc. Dùng ảnh có giấy phép (ví dụ Wikimedia Commons) hoặc tranh vẽ. Để trống thì không hiện.'],
                ['key' => 'report_intro_portrait_caption', 'label' => 'Chú thích dưới ảnh', 'type' => 'text', 'max' => 80],
                ['key' => 'report_intro_slogan', 'label' => 'Câu khẩu hiệu (các bước cách nhau dấu →)', 'type' => 'text', 'max' => 160],
            ],
            'Tên 6 nhóm trong báo cáo' => [
                ['key' => 'report_group_R_name', 'label' => 'R – tên', 'type' => 'text', 'max' => 40, 'hint' => 'Chỉ dùng trong báo cáo (web, PDF, email); các trang khác giữ tên ngắn. Để trống = tên mặc định của Thầy.'],
                ['key' => 'report_group_R_desc', 'label' => 'R – mô tả 1 dòng trên sơ đồ', 'type' => 'text', 'max' => 50],
                ['key' => 'report_group_I_name', 'label' => 'I – tên', 'type' => 'text', 'max' => 40],
                ['key' => 'report_group_I_desc', 'label' => 'I – mô tả 1 dòng trên sơ đồ', 'type' => 'text', 'max' => 50],
                ['key' => 'report_group_A_name', 'label' => 'A – tên', 'type' => 'text', 'max' => 40],
                ['key' => 'report_group_A_desc', 'label' => 'A – mô tả 1 dòng trên sơ đồ', 'type' => 'text', 'max' => 50],
                ['key' => 'report_group_S_name', 'label' => 'S – tên', 'type' => 'text', 'max' => 40],
                ['key' => 'report_group_S_desc', 'label' => 'S – mô tả 1 dòng trên sơ đồ', 'type' => 'text', 'max' => 50],
                ['key' => 'report_group_E_name', 'label' => 'E – tên', 'type' => 'text', 'max' => 40],
                ['key' => 'report_group_E_desc', 'label' => 'E – mô tả 1 dòng trên sơ đồ', 'type' => 'text', 'max' => 50],
                ['key' => 'report_group_C_name', 'label' => 'C – tên', 'type' => 'text', 'max' => 40],
                ['key' => 'report_group_C_desc', 'label' => 'C – mô tả 1 dòng trên sơ đồ', 'type' => 'text', 'max' => 50],
            ],
            'Tiêu đề kết quả và phần Nhóm sở thích' => [
                ['key' => 'report_kicker', 'label' => 'Dòng chữ nhỏ trên tiêu đề kết quả', 'type' => 'text', 'max' => 60],
                ['key' => 'report_opening', 'label' => 'Câu mở đầu', 'type' => 'text', 'max' => 200, 'hint' => 'Giữ {nhom1}, {nhom2}: tự thay bằng tên 2 nhóm nổi bật.'],
                ['key' => 'report_first_heading', 'label' => 'Nhãn nhóm thứ nhất', 'type' => 'text', 'max' => 40],
                ['key' => 'report_second_heading', 'label' => 'Nhãn nhóm thứ hai', 'type' => 'text', 'max' => 40],
                ['key' => 'report_third_heading', 'label' => 'Nhãn chữ thứ ba', 'type' => 'text', 'max' => 40],
                ['key' => 'report_combine_heading', 'label' => 'Tiêu đề ô "Khi hai nhóm kết hợp"', 'type' => 'text', 'max' => 60],
                ['key' => 'report_hex_caption', 'label' => 'Chú thích dưới hình lục giác', 'type' => 'text', 'max' => 120],
            ],
            'Ngành học tại Đức' => [
                ['key' => 'report_why_label', 'label' => 'Nhãn phần lý do', 'type' => 'text', 'max' => 40],
                ['key' => 'report_jobs_label', 'label' => 'Nhãn phần nghề', 'type' => 'text', 'max' => 40],
                ['key' => 'report_why_pair', 'label' => 'Lý do cho ngành nền của cặp', 'type' => 'text', 'max' => 200, 'hint' => 'Giữ {cap}: tự thay bằng tên cặp, ví dụ Nghiên cứu – Khám phá và Xã hội – Hỗ trợ con người.'],
                ['key' => 'report_why_catalog', 'label' => 'Lý do cho ngành khác', 'type' => 'text', 'max' => 200],
                ['key' => 'report_duplicate_notice', 'label' => 'Thông báo khi email đã có báo cáo trước', 'type' => 'textarea', 'max' => 300,
                    'hint' => 'Hiện đầu báo cáo (trên web) khi email này đã làm bài trước. Giữ {ngay} (ngày lần gần nhất), {so_lan} (số lần trước). Để trống để ẩn.',
                    'vars' => ['{ngay}' => 'ngày làm lần gần nhất', '{so_lan}' => 'số lần làm trước']],
                ['key' => 'report_majors_note', 'label' => 'Câu "chỉ mang tính tham khảo" đầu phần ngành', 'type' => 'textarea', 'max' => 400, 'hint' => 'Hiện trên web, PDF và email. Để trống để ẩn.'],
                ['key' => 'report_schools_label', 'label' => 'Nhãn phần trường', 'type' => 'text', 'max' => 40, 'hint' => 'Ví dụ: Vài trường tham khảo.'],
                ['key' => 'report_schools_per_major', 'label' => 'Số trường tham khảo mỗi ngành', 'type' => 'number', 'min' => 0, 'max' => 5, 'hint' => 'Chỉ lấy trường đã đánh dấu "Đã kiểm tra" ở "Trường đại học" > "Ngành của trường". 0 = không hiện trường.'],
            ],
            'Trường đại học gợi ý' => [
                ['key' => 'report_schools_max', 'label' => 'Số trường tối đa', 'type' => 'number', 'min' => 0, 'max' => 20,
                    'hint' => 'Gộp theo trường các ngành gợi ý ở phần ngành; trường dạy nhiều ngành của khách xếp trước. Chỉ lấy trường đã đánh dấu "Đã kiểm tra" ở "Trường đại học" > "Ngành của trường". 0 = ẩn phần này.'],
                ['key' => 'report_schools_note', 'label' => 'Câu dẫn đầu phần', 'type' => 'textarea', 'max' => 400, 'hint' => 'Hiện trên web, PDF và email. Để trống để ẩn.'],
                ['key' => 'report_schools_majors_label', 'label' => 'Nhãn các ngành của trường', 'type' => 'text', 'max' => 40],
                ['key' => 'report_schools_link_label', 'label' => 'Chữ trên link trường', 'type' => 'text', 'max' => 40],
            ],
            'Đọc thêm (bài viết trên web)' => [
                ['key' => 'report_reads_intro', 'label' => 'Câu dẫn', 'type' => 'text', 'max' => 160],
                ['key' => 'report_reads_more', 'label' => 'Chữ dưới mỗi bài', 'type' => 'text', 'max' => 40],
                ['key' => 'report_links', 'label' => 'Bài viết', 'type' => 'reads', 'max' => 6, 'hint' => 'Tối đa 6 bài; bài hiện theo thứ tự danh sách. Không bài nào hợp với mã của khách thì phần "Đọc thêm" tự ẩn.'],
            ],
            'Bước tiếp theo' => [
                ['key' => 'report_next_title', 'label' => 'Tiêu đề', 'type' => 'text', 'max' => 120],
                ['key' => 'report_next_text', 'label' => 'Đoạn dẫn', 'type' => 'textarea', 'max' => 400],
                ['key' => 'report_next_topics_heading', 'label' => 'Câu dẫn các chủ đề trao đổi', 'type' => 'text', 'max' => 100],
                ['key' => 'report_next_topic_1', 'label' => 'Chủ đề 1', 'type' => 'text', 'max' => 100, 'hint' => 'Để trống để ẩn.'],
                ['key' => 'report_next_topic_2', 'label' => 'Chủ đề 2', 'type' => 'text', 'max' => 100],
                ['key' => 'report_next_topic_3', 'label' => 'Chủ đề 3', 'type' => 'text', 'max' => 100],
                ['key' => 'report_zalo_button', 'label' => 'Chữ nút Zalo', 'type' => 'text', 'max' => 40, 'hint' => 'Nút chỉ hiện khi đã nhập số Zalo ở "Thương hiệu & liên hệ".'],
                ['key' => 'report_print_contact_title', 'label' => 'Tiêu đề khung liên hệ trên bản PDF', 'type' => 'text', 'max' => 60],
            ],
            'Lưu báo cáo (Tải PDF, Gửi email)' => [
                ['key' => 'report_save_text', 'label' => 'Câu dẫn', 'type' => 'text', 'max' => 160],
                ['key' => 'report_pdf_button', 'label' => 'Chữ nút tải PDF', 'type' => 'text', 'max' => 30],
                ['key' => 'report_pdf_hint', 'label' => 'Hướng dẫn lưu PDF', 'type' => 'text', 'max' => 160],
                ['key' => 'report_email_button', 'label' => 'Chữ nút gửi email', 'type' => 'text', 'max' => 40],
                ['key' => 'report_email_sent', 'label' => 'Báo đã gửi', 'type' => 'text', 'max' => 200, 'hint' => 'Giữ {email}: tự thay bằng email đã che bớt.', 'vars' => ['{email}' => 'email đã che bớt']],
                ['key' => 'report_email_limit', 'label' => 'Báo đã gửi quá số lần', 'type' => 'text', 'max' => 200],
                ['key' => 'report_email_max', 'label' => 'Mỗi lượt làm bài gửi tối đa', 'type' => 'number', 'unit' => 'lần', 'min' => 1, 'max' => 10, 'required' => true],
            ],
            'Email gửi báo cáo' => [
                ['key' => 'report_email_subject', 'label' => 'Tiêu đề email', 'type' => 'text', 'max' => 150, 'required' => true, 'hint' => 'Bấm nút "+ …" ở góc phải để chèn chỗ tự điền: {ma} mã Holland khách thấy, {nhom} tên các nhóm, {ngay_lam_bai} ngày làm bài.',
                    'vars' => ['{ma}' => 'mã Holland khách thấy', '{nhom}' => 'tên các nhóm', '{ngay_lam_bai}' => 'ngày làm bài']],
                ['key' => 'report_email_intro', 'label' => 'Câu mở đầu', 'type' => 'textarea', 'max' => 400,
                    'hint' => 'Có thể chèn {ma}, {nhom}, {ngay_lam_bai} bằng nút "+ …" ở góc phải.',
                    'vars' => ['{ma}' => 'mã Holland khách thấy', '{nhom}' => 'tên các nhóm', '{ngay_lam_bai}' => 'ngày làm bài']],
                ['key' => 'report_email_outro', 'label' => 'Câu cuối email', 'type' => 'textarea', 'max' => 300],
            ],
            'Lưu ý cuối báo cáo, làm lại' => [
                ['key' => 'report_note', 'label' => 'Chú thích cuối báo cáo', 'type' => 'textarea', 'max' => 1000,
                    'hint' => 'Hiện cuối báo cáo trên web, PDF và email; trang bìa PDF chỉ in đoạn đầu. Muốn tách đoạn thì để một dòng trống giữa hai đoạn. Để trống để ẩn.'],
                ['key' => 'report_tip', 'label' => 'Lời khuyên cuối báo cáo', 'type' => 'textarea', 'max' => 400],
                ['key' => 'report_retake', 'label' => 'Chữ nút làm lại', 'type' => 'text', 'max' => 60],
                ['key' => 'report_once_note', 'label' => 'Ghi chú báo cáo chỉ xem trên thẻ này', 'type' => 'text', 'max' => 160],
                ['key' => 'report_loading', 'label' => 'Chữ khi đang mở lại báo cáo', 'type' => 'text', 'max' => 60],
            ],
        ],
    ],

    'counselor_layout' => [
        'title' => 'Mẫu báo cáo tư vấn',
        'menu' => 'counselor-layout',
        'group' => 'report',
        'sections' => [
            'Chuẩn bị buổi tư vấn' => [
                ['key' => 'counsel_opening_script', 'label' => 'Gợi ý câu mở đầu cuộc gọi', 'type' => 'textarea', 'max' => 600,
                    'hint' => 'Giữ {ten} (tên học sinh), {nhom1}, {nhom2} (2 nhóm nổi bật), {nganh} (2 ngành hợp nhất): tự thay theo từng học sinh.'],
                ['key' => 'counsel_schools_per_major', 'label' => 'Số trường gợi ý mỗi ngành (Phần 3)', 'type' => 'number', 'min' => 0, 'max' => 15, 'default' => '8',
                    'hint' => 'Lấy từ "Trường đại học" > "Ngành của trường", trường đã kiểm tra xếp trước. 0 = không hiện trường.'],
            ],
            'R – Thực hành – Kỹ thuật' => [
                ['key' => 'counsel_theme_R_interests', 'label' => 'Sở thích', 'type' => 'textarea', 'max' => 160, 'default' => CounselorReport::THEMES['R'][0]],
                ['key' => 'counsel_theme_R_activities', 'label' => 'Hoạt động', 'type' => 'textarea', 'max' => 160, 'default' => CounselorReport::THEMES['R'][1]],
                ['key' => 'counsel_theme_R_skills', 'label' => 'Kỹ năng tiềm năng', 'type' => 'textarea', 'max' => 160, 'default' => CounselorReport::THEMES['R'][2]],
                ['key' => 'counsel_theme_R_values', 'label' => 'Giá trị', 'type' => 'textarea', 'max' => 160, 'default' => CounselorReport::THEMES['R'][3]],
            ],
            'I – Nghiên cứu – Khám phá' => [
                ['key' => 'counsel_theme_I_interests', 'label' => 'Sở thích', 'type' => 'textarea', 'max' => 160, 'default' => CounselorReport::THEMES['I'][0]],
                ['key' => 'counsel_theme_I_activities', 'label' => 'Hoạt động', 'type' => 'textarea', 'max' => 160, 'default' => CounselorReport::THEMES['I'][1]],
                ['key' => 'counsel_theme_I_skills', 'label' => 'Kỹ năng tiềm năng', 'type' => 'textarea', 'max' => 160, 'default' => CounselorReport::THEMES['I'][2]],
                ['key' => 'counsel_theme_I_values', 'label' => 'Giá trị', 'type' => 'textarea', 'max' => 160, 'default' => CounselorReport::THEMES['I'][3]],
            ],
            'A – Nghệ thuật – Sáng tạo' => [
                ['key' => 'counsel_theme_A_interests', 'label' => 'Sở thích', 'type' => 'textarea', 'max' => 160, 'default' => CounselorReport::THEMES['A'][0]],
                ['key' => 'counsel_theme_A_activities', 'label' => 'Hoạt động', 'type' => 'textarea', 'max' => 160, 'default' => CounselorReport::THEMES['A'][1]],
                ['key' => 'counsel_theme_A_skills', 'label' => 'Kỹ năng tiềm năng', 'type' => 'textarea', 'max' => 160, 'default' => CounselorReport::THEMES['A'][2]],
                ['key' => 'counsel_theme_A_values', 'label' => 'Giá trị', 'type' => 'textarea', 'max' => 160, 'default' => CounselorReport::THEMES['A'][3]],
            ],
            'S – Xã hội – Hỗ trợ con người' => [
                ['key' => 'counsel_theme_S_interests', 'label' => 'Sở thích', 'type' => 'textarea', 'max' => 160, 'default' => CounselorReport::THEMES['S'][0]],
                ['key' => 'counsel_theme_S_activities', 'label' => 'Hoạt động', 'type' => 'textarea', 'max' => 160, 'default' => CounselorReport::THEMES['S'][1]],
                ['key' => 'counsel_theme_S_skills', 'label' => 'Kỹ năng tiềm năng', 'type' => 'textarea', 'max' => 160, 'default' => CounselorReport::THEMES['S'][2]],
                ['key' => 'counsel_theme_S_values', 'label' => 'Giá trị', 'type' => 'textarea', 'max' => 160, 'default' => CounselorReport::THEMES['S'][3]],
            ],
            'E – Quản lý – Kinh doanh' => [
                ['key' => 'counsel_theme_E_interests', 'label' => 'Sở thích', 'type' => 'textarea', 'max' => 160, 'default' => CounselorReport::THEMES['E'][0]],
                ['key' => 'counsel_theme_E_activities', 'label' => 'Hoạt động', 'type' => 'textarea', 'max' => 160, 'default' => CounselorReport::THEMES['E'][1]],
                ['key' => 'counsel_theme_E_skills', 'label' => 'Kỹ năng tiềm năng', 'type' => 'textarea', 'max' => 160, 'default' => CounselorReport::THEMES['E'][2]],
                ['key' => 'counsel_theme_E_values', 'label' => 'Giá trị', 'type' => 'textarea', 'max' => 160, 'default' => CounselorReport::THEMES['E'][3]],
            ],
            'C – Tổ chức – Quy trình' => [
                ['key' => 'counsel_theme_C_interests', 'label' => 'Sở thích', 'type' => 'textarea', 'max' => 160, 'default' => CounselorReport::THEMES['C'][0]],
                ['key' => 'counsel_theme_C_activities', 'label' => 'Hoạt động', 'type' => 'textarea', 'max' => 160, 'default' => CounselorReport::THEMES['C'][1]],
                ['key' => 'counsel_theme_C_skills', 'label' => 'Kỹ năng tiềm năng', 'type' => 'textarea', 'max' => 160, 'default' => CounselorReport::THEMES['C'][2]],
                ['key' => 'counsel_theme_C_values', 'label' => 'Giá trị', 'type' => 'textarea', 'max' => 160, 'default' => CounselorReport::THEMES['C'][3]],
            ],
        ],
    ],

    'seo' => [
        'title' => 'SEO & chia sẻ',
        'menu' => 'seo',
        'group' => 'seo',
        'sections' => [
            'Trang bắt đầu' => [
                ['key' => 'seo_home_title', 'label' => 'Tiêu đề trên Google', 'type' => 'text', 'required' => true, 'hint' => 'Khoảng 50–60 ký tự, có từ khách hay tìm, ví dụ "Trắc nghiệm Holland miễn phí".'],
                ['key' => 'seo_home_description', 'label' => 'Mô tả dưới tiêu đề', 'type' => 'textarea', 'hint' => 'Khoảng 150 ký tự: bài test giúp gì, miễn phí, mất bao lâu.'],
                ['key' => 'seo_share_image', 'label' => 'Ảnh khi chia sẻ link (Facebook, Zalo)', 'type' => 'image', 'hint' => 'Ảnh ngang khoảng 1200 × 630. Để trống thì Facebook, Zalo tự chọn.'],
            ],
        ],
    ],

    'system' => [
        'title' => 'Cài đặt chung',
        'menu' => 'system',
        'group' => 'system',
        'sections' => [
            'Nhật ký tự dọn (chạy mỗi đêm lúc 03:00)' => [
                ['key' => 'logs_keep_months', 'label' => 'Nhật ký hoạt động giữ', 'type' => 'number', 'unit' => 'tháng', 'min' => 1, 'max' => 120, 'required' => true, 'hint' => 'Ghi liên tục; dòng cũ hơn số tháng này tự xóa để không tràn dữ liệu. Thầy đề xuất 12 tháng.'],
                ['key' => 'tracking_keep_months', 'label' => 'Hành vi khách (mở trang, bấm nút) giữ', 'type' => 'number', 'unit' => 'tháng', 'min' => 1, 'max' => 120, 'required' => true],
                ['key' => 'crm_sent_keep_days', 'label' => 'Gói đã gửi CRM thành công giữ', 'type' => 'number', 'unit' => 'ngày', 'min' => 7, 'max' => 3650, 'required' => true, 'hint' => 'Gói lỗi, đang chờ thì không xóa. Khách vẫn còn nguyên ở CRM.'],
                ['key' => 'app_log_keep_days', 'label' => 'File nhật ký lỗi của phần mềm giữ', 'type' => 'number', 'unit' => 'ngày', 'min' => 1, 'max' => 365, 'required' => true, 'hint' => 'storage/logs: mỗi ngày một file. Bị tấn công làm log tăng vọt thì ổ cũng không bị đầy.'],
            ],
            'Sao lưu (chạy mỗi đêm lúc 02:00)' => [
                ['key' => 'backup_keep_days', 'label' => 'Giữ bản sao lưu hằng ngày', 'type' => 'number', 'unit' => 'ngày', 'min' => 1, 'max' => 365, 'required' => true],
                ['key' => 'backup_keep_weeks', 'label' => 'Giữ thêm mỗi tuần một bản trong', 'type' => 'number', 'unit' => 'tuần', 'min' => 0, 'max' => 260, 'required' => true, 'hint' => 'Bản cuối cùng của mỗi tuần được giữ lâu hơn để quay lại khi web bị phá mà phát hiện muộn. 0 = không giữ.'],
            ],
            'Chống truy cập bất thường' => [
                ['key' => 'security_requests_per_minute', 'label' => 'Mỗi địa chỉ IP được gửi tối đa', 'type' => 'number', 'unit' => 'yêu cầu / phút', 'min' => 30, 'max' => 10000, 'required' => true, 'hint' => 'Người dùng bình thường dưới 100. Vượt nhiều lần trong 10 phút thì IP tự bị chặn; xem ở "Chặn IP".'],
                ['key' => 'security_block_minutes', 'label' => 'Tự chặn trong', 'type' => 'number', 'unit' => 'phút', 'min' => 1, 'max' => 10080, 'required' => true],
                ['key' => 'security_allowlist', 'label' => 'IP không bao giờ bị chặn (văn phòng)', 'type' => 'textarea', 'hint' => 'Mỗi dòng một IP hoặc dải IP, ví dụ 113.161.10.20 hoặc 113.161.10.0/24.'],
            ],
            'Khách hàng mới' => [
                ['key' => 'contacts_days', 'label' => 'Nhân viên thấy được khách trong vòng', 'type' => 'number', 'unit' => 'ngày gần nhất', 'min' => 1, 'max' => 365, 'required' => true, 'hint' => 'Không ghi ra trên trang của nhân viên.'],
            ],
        ],
    ],

    'appearance' => [
        'title' => 'Thương hiệu & liên hệ',
        'menu' => 'appearance',
        'group' => 'general',
        'preview' => 'home',
        'sections' => [
            'Thương hiệu' => [
                ['key' => 'site_name', 'label' => 'Tên đơn vị', 'type' => 'text', 'required' => true],
                ['key' => 'brand_title', 'label' => 'Tên cạnh logo (đầu và chân trang)', 'type' => 'text', 'hint' => 'Ví dụ: VIGER.EDU.VN'],
                ['key' => 'site_tagline', 'label' => 'Dòng chữ dưới tên', 'type' => 'text', 'hint' => 'Ví dụ: From Vietnam to Europe'],
                ['key' => 'test_name', 'label' => 'Tên bài test', 'type' => 'text', 'required' => true, 'hint' => 'Hiện dưới tên đơn vị và trên tab trình duyệt.'],
                ['key' => 'logo_path', 'label' => 'Logo', 'type' => 'image', 'hint' => 'Ảnh vuông, nền trong suốt (PNG) là đẹp nhất.'],
                ['key' => 'favicon_path', 'label' => 'Biểu tượng trên tab trình duyệt (favicon)', 'type' => 'image', 'hint' => 'Ảnh vuông nhỏ, ví dụ 64×64px.'],
                ['key' => 'primary_color', 'label' => 'Màu chủ đạo', 'type' => 'color', 'hint' => 'Màu nút bấm và điểm nhấn.'],
                ['key' => 'text_color', 'label' => 'Màu chữ', 'type' => 'color'],
                ['key' => 'font_body', 'label' => 'Font chữ nội dung', 'type' => 'font'],
                ['key' => 'font_heading', 'label' => 'Font chữ tiêu đề', 'type' => 'font'],
                ['key' => 'font_accent', 'label' => 'Font chữ viết tay', 'type' => 'font', 'hint' => 'Dùng cho phần chữ nghiêng nổi bật của tiêu đề và chú thích ảnh ở trang mở đầu. Nên chọn Dancing Script, Great Vibes hoặc Pacifico (có đủ dấu tiếng Việt).'],
            ],
            'Về web chính' => [
                ['key' => 'main_site_url', 'label' => 'Địa chỉ web chính', 'type' => 'url', 'hint' => 'Bấm logo thì về địa chỉ này; chân trang có link quay về.'],
                ['key' => 'main_site_link_text', 'label' => 'Chữ link quay về web chính', 'type' => 'text'],
            ],
            'Chân trang' => [
                ['key' => 'hotline', 'label' => 'Hotline', 'type' => 'text', 'hint' => 'Hiện ở chân trang và nút "Gọi tư vấn" trên trang kết quả. Để trống để ẩn.'],
                ['key' => 'zalo', 'label' => 'Số Zalo', 'type' => 'text', 'hint' => 'Hiện nút "Nhắn Zalo". Để trống để ẩn.'],
                ['key' => 'email', 'label' => 'Email liên hệ', 'type' => 'email'],
                ['key' => 'address', 'label' => 'Địa chỉ', 'type' => 'textarea'],
                ['key' => 'copyright', 'label' => 'Dòng bản quyền', 'type' => 'text', 'hint' => 'Năm hiện tại tự thêm phía trước.'],
            ],
        ],
    ],
];
