<?php

namespace App\Support;

use App\Models\AdminActivity;
use App\Models\Setting;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Các khối nội dung của trang giới thiệu, lưu trong settings.intro_blocks (JSON):
 * [{id, type, enabled, data: {...}}]. Thứ tự trong danh sách = thứ tự trên trang.
 */
final class IntroBlocks
{
    public const SETTING_KEY = 'intro_blocks';

    public const SUBJECT = AdminActivity::SUBJECT_SETTINGS.'.intro-blocks';

    /** Ảnh: ảnh có sẵn (img/…), ảnh trong thư viện (storage/…) hoặc link https. */
    private const IMAGE_RULE = ['nullable', 'string', 'max:255', 'regex:#^((img|storage)/[A-Za-z0-9_\-./]+|https://\S+)$#'];

    /** Độ rộng ảnh so với chỗ dành cho ảnh, tính bằng %. */
    private const WIDTH_RULE = ['nullable', 'integer', 'min:20', 'max:100'];

    /**
     * Loại khối => [tên, mô tả].
     *
     * @var array<string, array{0: string, 1: string}>
     */
    public const TYPES = [
        'steps' => ['Cách làm bài', 'Các bước làm bài, đánh số 1, 2, 3…'],
        'groups' => ['6 nhóm Holland', 'Giải thích phương pháp, hình lục giác và 6 thẻ R, I, A, S, E, C (mô tả bấm sửa trực tiếp trên trang), kèm ngành tại Đức nên tìm hiểu.'],
        'text_image' => ['Chữ và ảnh', 'Một đoạn nội dung có định dạng, kèm ảnh bên trái hoặc phải và nút bấm (không bắt buộc).'],
        'quiz' => ['Bài làm trông thế nào', 'Một câu hỏi mẫu với 5 mức sao (lấy đúng tên 5 mức đang dùng trong bài) và vài ý ngắn về bài làm.'],
        'cta' => ['Nút làm bài cuối trang', 'Tiêu đề, một câu ngắn và nút bắt đầu làm bài.'],
        'faq' => ['Câu hỏi thường gặp', 'Danh sách câu hỏi, bấm vào để xem câu trả lời.'],
        'testimonials' => ['Cảm nhận phụ huynh / học sinh', 'Lời nhận xét thật kèm tên và vai trò người nói.'],
    ];

    /**
     * @return list<array{id: string, type: string, enabled: bool, data: array<string, mixed>}>
     */
    public static function all(): array
    {
        $blocks = json_decode((string) setting(self::SETTING_KEY, '[]'), true);

        return is_array($blocks)
            ? array_values(array_filter($blocks, fn ($block) => is_array($block) && isset($block['id'], self::TYPES[$block['type'] ?? '']))
            ) : [];
    }

    /**
     * Khối đang bật (cho trang khách).
     *
     * @return list<array{id: string, type: string, enabled: bool, data: array<string, mixed>}>
     */
    public static function enabled(): array
    {
        return array_values(array_filter(self::all(), fn (array $block) => $block['enabled'] ?? false));
    }

    /**
     * @return array{id: string, type: string, enabled: bool, data: array<string, mixed>}|null
     */
    public static function find(string $id): ?array
    {
        return collect(self::all())->firstWhere('id', $id);
    }

    public static function newId(): string
    {
        return Str::lower(Str::random(8));
    }

    public static function typeLabel(string $type): string
    {
        return self::TYPES[$type][0] ?? $type;
    }

    /**
     * Kiểm tra + chuẩn hóa nội dung một khối theo loại (bỏ dòng trống, lọc HTML, tự thêm https:// cho link nút).
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public static function normalize(string $type, array $input): array
    {
        $input['items'] = array_values((array) ($input['items'] ?? []));
        $input['button_url'] = LinkNormalizer::normalize($input['button_url'] ?? null);
        $title = 'Khối "'.(trim((string) ($input['title'] ?? '')) ?: self::typeLabel($type)).'"';

        $rules = ['title' => ['nullable', 'string', 'max:150']] + match ($type) {
            'steps' => ['items' => ['array', 'max:8'], 'items.*.title' => ['nullable', 'string', 'max:150'], 'items.*.text' => ['nullable', 'string', 'max:500'], 'note' => ['nullable', 'string', 'max:300'], 'in_hero' => ['nullable', 'boolean']],
            'groups' => ['intro' => ['nullable', 'string', 'max:1500'], 'body' => ['nullable', 'string', 'max:20000'], 'image' => self::IMAGE_RULE, 'image_width' => self::WIDTH_RULE,
                'image_caption' => ['nullable', 'string', 'max:200'], 'show_majors' => ['nullable', 'boolean'], 'majors_count' => ['nullable', 'integer', 'min:1', 'max:6'], 'majors_label' => ['nullable', 'string', 'max:80']],
            'quiz' => ['intro' => ['nullable', 'string', 'max:1500'], 'question' => ['nullable', 'string', 'max:200'], 'note' => ['nullable', 'string', 'max:800'],
                'items' => ['array', 'max:6'], 'items.*.title' => ['nullable', 'string', 'max:80'], 'items.*.text' => ['nullable', 'string', 'max:200']],
            'cta' => ['intro' => ['nullable', 'string', 'max:500'], 'button_text' => ['nullable', 'string', 'max:60'], 'note' => ['nullable', 'string', 'max:300']],
            'text_image' => ['body' => ['nullable', 'string', 'max:20000'], 'image' => self::IMAGE_RULE,
                'image_alt' => ['nullable', 'string', 'max:150'], 'image_side' => ['nullable', Rule::in(['left', 'right'])], 'image_width' => self::WIDTH_RULE, 'image_caption' => ['nullable', 'string', 'max:200'],
                'button_text' => ['nullable', 'string', 'max:60'], 'button_url' => ['nullable', 'required_with:button_text', 'url:http,https', 'max:255']],
            'faq' => ['items' => ['array', 'max:30'], 'items.*.question' => ['nullable', 'string', 'max:300'], 'items.*.answer' => ['nullable', 'string', 'max:5000']],
            'testimonials' => ['items' => ['array', 'max:20'], 'items.*.quote' => ['nullable', 'string', 'max:800'], 'items.*.name' => ['nullable', 'string', 'max:100'], 'items.*.role' => ['nullable', 'string', 'max:100']],
            default => [],
        };

        $data = Validator::make($input, $rules, [
            'button_url.url' => $title.': địa chỉ nút chưa đúng. Ví dụ: viger.edu.vn/du-hoc-duc',
            'button_url.required_with' => $title.': có chữ trên nút thì cần nhập địa chỉ nút.',
            'image.regex' => $title.': ảnh chưa đúng, vui lòng chọn lại.',
            'max' => $title.': nội dung quá dài.',
            'image_width.min' => $title.': độ rộng ảnh nhỏ nhất là :min%.',
            'image_width.max' => $title.': độ rộng ảnh lớn nhất là :max%.',
            'majors_count.max' => $title.': mỗi nhóm hiện tối đa :max ngành.',
        ])->validate();

        $data['title'] = trim((string) ($data['title'] ?? ''));
        $rows = fn (string $first) => collect($data['items'] ?? [])->filter(fn ($row) => filled($row[$first] ?? null))->values();

        return match ($type) {
            'steps' => ['title' => $data['title'], 'in_hero' => (bool) ($data['in_hero'] ?? false), 'note' => trim((string) ($data['note'] ?? '')),
                'items' => $rows('title')->map(fn ($row) => ['title' => trim($row['title']), 'text' => trim((string) ($row['text'] ?? ''))])->all()],
            'groups' => ['title' => $data['title'], 'intro' => trim((string) ($data['intro'] ?? '')), 'body' => HtmlSanitizer::clean($data['body'] ?? ''),
                'image' => $data['image'] ?? '', 'image_width' => (int) ($data['image_width'] ?? 100), 'image_caption' => trim((string) ($data['image_caption'] ?? '')),
                'show_majors' => (bool) ($data['show_majors'] ?? false), 'majors_count' => (int) ($data['majors_count'] ?? 3), 'majors_label' => trim((string) ($data['majors_label'] ?? ''))],
            'quiz' => ['title' => $data['title'], 'intro' => trim((string) ($data['intro'] ?? '')), 'question' => trim((string) ($data['question'] ?? '')), 'note' => trim((string) ($data['note'] ?? '')),
                'items' => $rows('title')->map(fn ($row) => ['title' => trim($row['title']), 'text' => trim((string) ($row['text'] ?? ''))])->all()],
            'cta' => ['title' => $data['title'], 'intro' => trim((string) ($data['intro'] ?? '')), 'button_text' => trim((string) ($data['button_text'] ?? '')), 'note' => trim((string) ($data['note'] ?? ''))],
            'text_image' => ['title' => $data['title'], 'body' => HtmlSanitizer::clean($data['body'] ?? ''), 'image' => $data['image'] ?? '',
                'image_alt' => trim((string) ($data['image_alt'] ?? '')), 'image_side' => $data['image_side'] ?? 'right',
                'image_width' => (int) ($data['image_width'] ?? 100), 'image_caption' => trim((string) ($data['image_caption'] ?? '')),
                'button_text' => trim((string) ($data['button_text'] ?? '')), 'button_url' => trim((string) ($data['button_url'] ?? ''))],
            'faq' => ['title' => $data['title'],
                'items' => $rows('question')->map(fn ($row) => ['question' => trim($row['question']), 'answer' => HtmlSanitizer::clean($row['answer'] ?? '')])->all()],
            'testimonials' => ['title' => $data['title'],
                'items' => $rows('quote')->map(fn ($row) => ['quote' => trim($row['quote']), 'name' => trim((string) ($row['name'] ?? '')), 'role' => trim((string) ($row['role'] ?? ''))])->all()],
            default => ['title' => $data['title']],
        };
    }

    /**
     * Lưu danh sách khối và ghi nhật ký (có "Khôi phục phiên bản này").
     *
     * @param  list<array<string, mixed>>  $blocks
     */
    public static function save(array $blocks, string $description): void
    {
        $before = Setting::query()->where('key', self::SETTING_KEY)->value('value');
        $after = json_encode(array_values($blocks), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($before === $after) {
            return;
        }

        Setting::put(self::SETTING_KEY, $after, 'intro');
        AdminActivity::record(AdminActivity::ACTION_UPDATE, self::SUBJECT, null, $description,
            [self::SETTING_KEY => $before], [self::SETTING_KEY => $after]);
    }

    /**
     * Nội dung mẫu khi cài mới (trang mở đầu dạng bài giới thiệu, Vân chốt 03/12/2026): Holland là ai, 6 nhóm và hình lục giác,
     * bài làm trông thế nào, cách làm bài, câu hỏi thường gặp, nút làm bài cuối trang. Đoạn của Thầy giữ nguyên chữ.
     * Mọi khối sửa, ẩn, đổi thứ tự được ở admin "Trang giới thiệu" > "Các khối nội dung".
     *
     * @return list<array{id: string, type: string, enabled: bool, data: array<string, mixed>}>
     */
    public static function defaults(): array
    {
        return [
            ['id' => 'about01', 'type' => 'text_image', 'enabled' => true, 'data' => [
                'title' => 'Trắc nghiệm Holland là gì?',
                'body' => '<p>John L. Holland (1919 – 2008) là tiến sĩ tâm lý học người Mỹ. Ông được biết đến nhiều nhất qua <strong>lý thuyết lựa chọn nghề nghiệp</strong>, thường gọi là <strong>mật mã Holland</strong> (Holland Code). Theo Holland, nghề nghiệp một người chọn chính là cách người đó thể hiện cá tính của mình.</p>'
                    .'<p>Trắc nghiệm Holland Code được xây dựng dựa trên lý thuyết lựa chọn nghề nghiệp của nhà tâm lý học người Mỹ John L. Holland. Theo lý thuyết này, mỗi người có những đặc điểm sở thích, khuynh hướng cá nhân và sự ưu tiên đối với các hoạt động cũng như môi trường làm việc khác nhau. Việc lựa chọn nghề nghiệp phù hợp với những đặc điểm đó có thể góp phần nâng cao động lực học tập, sự hài lòng trong công việc và khả năng phát triển nghề nghiệp lâu dài.</p>'
                    .'<p>Ngày nay, mô hình của Holland được dùng trong hướng nghiệp ở nhiều nước, giúp học sinh và sinh viên tự khám phá sở thích của mình trước khi chọn ngành.</p>',
                'image' => '', 'image_alt' => '', 'image_side' => 'right', 'image_width' => 100, 'image_caption' => '', 'button_text' => '', 'button_url' => '',
            ]],
            ['id' => 'riasec01', 'type' => 'groups', 'enabled' => true, 'data' => [
                'title' => '6 nhóm sở thích trong mật mã Holland',
                'intro' => 'Holland phân chia sở thích nghề nghiệp thành sáu nhóm cơ bản, được gọi chung là RIASEC: Thực hành – Kỹ thuật (R), Nghiên cứu – Khám phá (I), Nghệ thuật – Sáng tạo (A), Xã hội – Hỗ trợ con người (S), Quản lý – Kinh doanh (E) và Tổ chức – Quy trình (C). Mỗi người thường mang đặc điểm của nhiều nhóm với mức độ khác nhau. Sự kết hợp của hai hoặc ba nhóm nổi trội tạo thành mã Holland, giúp nhận diện khuynh hướng sở thích nghề nghiệp của mỗi cá nhân.',
                'body' => '<p>Holland xếp 6 nhóm lên một hình lục giác, theo 4 hướng mà con người thích làm việc cùng: <strong>sự vật, ý tưởng, con người và dữ liệu</strong>.</p>'
                    .'<ul><li>Hai nhóm <strong>nằm cạnh nhau</strong> có nhiều điểm giống nhau, ví dụ Nghiên cứu và Nghệ thuật.</li>'
                    .'<li>Hai nhóm <strong>nằm đối diện</strong> khác nhau nhiều nhất, ví dụ Thực hành và Xã hội.</li></ul>'
                    .'<p>Phần lớn mọi người là sự kết hợp của hai nhóm, vì vậy khi chọn ngành nên xem cả hai nhóm nổi bật nhất của mình.</p>',
                'image' => 'img/holland/luc-giac-riasec.jpg',
                'image_width' => 100,
                'image_caption' => 'Hình lục giác RIASEC, phỏng theo John L. Holland (1973)',
                'show_majors' => true,
                'majors_count' => 3,
                'majors_label' => 'Ngành tại Đức nên tìm hiểu',
            ]],
            ['id' => 'quiz01', 'type' => 'quiz', 'enabled' => true, 'data' => [
                'title' => 'Bài trắc nghiệm của VIGER EDU',
                'intro' => 'Thông qua bảng trắc nghiệm {so_cau} câu hỏi, VIGER EDU giúp học sinh khám phá những hoạt động mà mình yêu thích, nhận diện khuynh hướng nghề nghiệp nổi trội, từ đó tìm hiểu các ngành học, vị trí công việc và môi trường làm việc có thể phù hợp trong tương lai.',
                'question' => 'Tôi thích lắp một mô hình cơ khí từ các bộ phận rời.',
                'items' => [
                    ['title' => '{so_cau} câu hỏi ngắn', 'text' => '6 câu mỗi trang, chọn từ 1 đến 5 sao.'],
                    ['title' => 'Khoảng 8 phút', 'text' => 'Không có câu đúng hay sai, chỉ có câu giống bạn nhất.'],
                    ['title' => 'Miễn phí', 'text' => 'Xem ngay mã Holland của bạn khi làm xong.'],
                ],
                'note' => 'Kết quả trắc nghiệm không phải là sự đánh giá trí thông minh, năng lực học tập hay sự khẳng định rằng học sinh chỉ phù hợp với một số nghề nhất định. Đây là cơ sở ban đầu để học sinh hiểu mình hơn, đồng thời giúp phụ huynh có thêm thông tin để lắng nghe, thấu hiểu và đồng hành cùng con trong quá trình lựa chọn ngành học, nghề nghiệp. Việc định hướng cần kết hợp thêm năng lực học tập, giá trị nghề nghiệp, nguyện vọng cá nhân và cơ hội phát triển trong tương lai.',
            ]],
            ['id' => 'steps02', 'type' => 'steps', 'enabled' => true, 'data' => [
                'title' => 'Cách làm bài',
                'in_hero' => false,
                'items' => [
                    ['title' => 'Trả lời các câu hỏi', 'text' => 'Đọc từng câu và chọn số sao đúng nhất với bạn: 1 sao là hoàn toàn không giống, 5 sao là hoàn toàn giống.'],
                    ['title' => 'Xem kết quả sơ lược', 'text' => 'Làm xong là thấy ngay mã Holland và hai nhóm sở thích nổi bật nhất của bạn.'],
                    ['title' => 'Nhận báo cáo đầy đủ', 'text' => 'Điền vài thông tin, nhập mã gửi qua email để xem báo cáo kèm các ngành học tại Đức phù hợp. Chuyên viên VIGER EDU sẽ liên hệ khi bạn cần tư vấn thêm.'],
                ],
                'note' => 'Phụ huynh có thể làm cùng con hoặc tự làm để hiểu thêm về con.',
            ]],
            ['id' => 'faq02', 'type' => 'faq', 'enabled' => true, 'data' => [
                'title' => 'Câu hỏi thường gặp',
                'items' => [
                    ['question' => 'Làm bài trắc nghiệm có mất phí không?', 'answer' => '<p>Không. Bài trắc nghiệm và kết quả hoàn toàn miễn phí.</p>'],
                    ['question' => 'Mã Holland của tôi có mấy chữ?', 'answer' => '<p>Kết quả cho bạn mã gồm 2 chữ, là 2 nhóm sở thích nổi bật nhất, ví dụ IS (Nghiên cứu và Xã hội). Báo cáo giải thích từng nhóm và gợi ý các ngành học tại Đức liên quan.</p>'],
                    ['question' => 'Kết quả có cho biết chắc chắn tôi nên học ngành nào không?', 'answer' => '<p>Không. Kết quả cho biết nhóm sở thích nổi bật và gợi ý những ngành nên tìm hiểu. Khi chọn ngành, bạn nên cân nhắc thêm năng lực học tập, điều kiện gia đình và ý kiến của chuyên viên tư vấn.</p>'],
                    ['question' => 'Phụ huynh có thể làm bài thay cho con không?', 'answer' => '<p>Kết quả chính xác nhất khi học sinh tự trả lời. Phụ huynh có thể ngồi cùng con, hoặc tự làm để hiểu thêm về sở thích của con.</p>'],
                    ['question' => 'Thông tin tôi điền được dùng để làm gì?', 'answer' => '<p>Thông tin chỉ được dùng để gửi kết quả và để chuyên viên tư vấn liên hệ trao đổi về du học. Chúng tôi không chia sẻ thông tin cho bên thứ ba.</p>'],
                ],
            ]],
            ['id' => 'cta01', 'type' => 'cta', 'enabled' => true, 'data' => [
                'title' => 'Sẵn sàng tìm mật mã Holland của bạn?',
                'intro' => 'Hãy thả lỏng và trả lời thật lòng. Không có câu đúng hay sai, chỉ có câu giống bạn nhất.',
                'button_text' => 'Bắt đầu làm bài',
                'note' => '',
            ]],
        ];
    }

    /**
     * Mã khối mẫu của bản cũ (trước 03/12/2026), để nâng cấp máy chủ đang chạy: khối cũ còn tắt thì thay bằng bộ khối mới.
     */
    public const LEGACY_IDS = ['steps01', 'groups01', 'faq01'];
}
