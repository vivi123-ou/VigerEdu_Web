<?php

namespace App\Modules\Assessment\Support;

use App\Modules\Assessment\Models\RiasecType;
use App\Modules\Assessment\Services\ScoringEngine;

/**
 * Làm gì:   Bố cục báo cáo khách (Thầy / Vân 03/12/2026, thiết kế "Hồ sơ học thuật châu Âu"):
 *           thứ tự các phần, phần nào hiện, tiêu đề từng phần; tên dài và mô tả 1 dòng của 6 nhóm CHỈ dùng trong báo cáo
 *           (trang khác giữ tên ngắn); sơ đồ 6 nhóm RIASEC; link "Đọc thêm" lọc theo mã của khách.
 *           Mọi giá trị lấy từ cài đặt (trang admin "Mẫu báo cáo khách hàng"), có giá trị mặc định; cài đặt đọc một lần rồi giữ trong cache.
 * Ai gọi:   CustomerReport, view public/partials/report-*.blade.php, email báo cáo, trang admin "Mẫu báo cáo khách hàng".
 * Dữ liệu:  settings (report_sections, report_links, report_group_*), riasec_types.
 */
final class ReportLayout
{
    /** Khóa phần => [tên trên admin, có đánh số 01, 02… không, tiêu đề mặc định khách thấy]. Thêm phần mới: thêm một dòng ở đây và một view public/report/<khóa>. */
    public const SECTIONS = [
        'intro' => ['Giới thiệu Holland (trước kết quả)', false, 'Hiểu về kết quả trắc nghiệm Holland Code'],
        'groups' => ['Nhóm sở thích', true, 'Nhóm sở thích của bạn'],
        'scale' => ['Mức độ quan tâm 6 nhóm', true, 'Mức độ quan tâm theo 6 nhóm'],
        'majors' => ['Ngành học tại Đức', true, 'Ngành học tại Đức phù hợp với bạn'],
        'schools' => ['Trường đại học gợi ý', true, 'Các trường đại học gợi ý phù hợp'],
        'reads' => ['Đọc thêm (bài viết trên web)', true, 'Đọc thêm'],
        'next' => ['Bước tiếp theo', true, 'Bước tiếp theo'],
        'save' => ['Lưu báo cáo (Tải PDF, Gửi email)', false, 'Lưu báo cáo của bạn'],
        'notes' => ['Lưu ý cuối báo cáo', false, 'Lưu ý'],
    ];

    /** Tiêu đề mặc định từ các ô cũ (giữ chữ admin đã sửa trước đây). */
    private const LEGACY_TITLES = ['groups' => 'report_sec1', 'scale' => 'report_sec2', 'majors' => 'report_sec3', 'next' => 'report_sec4'];

    /** Tên dài, mô tả 1 dòng, màu, icon (đường SVG, khung 24×24) của 6 nhóm trên sơ đồ. */
    public const GROUPS = [
        'R' => ['Thực hành – Kỹ thuật', 'Máy móc, công cụ, vật thật', '#B45309', 'M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.6 2.6-2.4-.6-.6-2.4z'],
        'I' => ['Nghiên cứu – Khám phá', 'Quan sát, phân tích, tìm nguyên nhân', '#1D4ED8', 'M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14zM21 21l-5-5'],
        'A' => ['Nghệ thuật – Sáng tạo', 'Ý tưởng, cái đẹp, sự độc đáo', '#7E22CE', 'M12 3a9 9 0 1 0 0 18c1.5 0 2-1.2 1.3-2.2-.8-1.1 0-2.8 1.5-2.8H17a4 4 0 0 0 4-4c0-5-4-9-9-9zM7.5 11h.01M10.5 7.5h.01M15 7.5h.01'],
        'S' => ['Xã hội – Hỗ trợ con người', 'Giúp đỡ, hướng dẫn, chăm sóc', '#C1121F', 'M9 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM3 20c0-3.3 2.7-6 6-6s6 2.7 6 6M16 11a3 3 0 1 0 0-6M21 20c0-2.8-1.9-5.1-4.5-5.8'],
        'E' => ['Quản lý – Kinh doanh', 'Dẫn dắt, thuyết phục, ra quyết định', '#0F766E', 'M3 17l6-6 4 4 8-8M15 7h6v6'],
        'C' => ['Tổ chức – Quy trình', 'Sắp xếp, chính xác, theo quy trình', '#334155', 'M9 6h11M9 12h11M9 18h11M4 6l1 1 2-2M4 12l1 1 2-2M4 18l1 1 2-2'],
    ];

    /** Đoạn giới thiệu mặc định (nguyên văn của Thầy, 03/12/2026). */
    public const INTRO_DEFAULT = '<p>Trắc nghiệm Holland Code được xây dựng dựa trên lý thuyết lựa chọn nghề nghiệp của nhà tâm lý học người Mỹ John L. Holland. Theo lý thuyết này, mỗi người có những đặc điểm sở thích, khuynh hướng cá nhân và sự ưu tiên đối với các hoạt động cũng như môi trường làm việc khác nhau. Việc lựa chọn nghề nghiệp phù hợp với những đặc điểm đó có thể góp phần nâng cao động lực học tập, sự hài lòng trong công việc và khả năng phát triển nghề nghiệp lâu dài.</p>'
        .'<p>Holland phân chia sở thích nghề nghiệp thành sáu nhóm cơ bản, được gọi chung là RIASEC: Thực hành – Kỹ thuật (R), Nghiên cứu – Khám phá (I), Nghệ thuật – Sáng tạo (A), Xã hội – Hỗ trợ con người (S), Quản lý – Kinh doanh (E) và Tổ chức – Quy trình (C). Mỗi người thường mang đặc điểm của nhiều nhóm với mức độ khác nhau. Sự kết hợp của hai hoặc ba nhóm nổi trội tạo thành mã Holland, giúp nhận diện khuynh hướng sở thích nghề nghiệp của mỗi cá nhân.</p>'
        .'<p>Thông qua bảng trắc nghiệm 36 câu hỏi, VIGER EDU giúp học sinh khám phá những hoạt động mà mình yêu thích, nhận diện khuynh hướng nghề nghiệp nổi trội, từ đó tìm hiểu các ngành học, vị trí công việc và môi trường làm việc có thể phù hợp trong tương lai.</p>'
        .'<p>Kết quả trắc nghiệm không phải là sự đánh giá trí thông minh, năng lực học tập hay sự khẳng định rằng học sinh chỉ phù hợp với một số nghề nhất định. Đây là cơ sở ban đầu để học sinh hiểu mình hơn, đồng thời giúp phụ huynh có thêm thông tin để lắng nghe, thấu hiểu và đồng hành cùng con trong quá trình lựa chọn ngành học, nghề nghiệp. Việc định hướng cần kết hợp thêm năng lực học tập, giá trị nghề nghiệp, nguyện vọng cá nhân và cơ hội phát triển trong tương lai.</p>';

    /** @var array<string, string>|null */
    private static ?array $typeNames = null;

    /**
     * Các phần theo thứ tự admin xếp, kèm tiêu đề, có hiện không và số thứ tự (chỉ đánh số phần đang hiện).
     *
     * @return list<array{key: string, label: string, title: string, enabled: bool, numbered: bool, no: ?string}>
     */
    public static function sections(): array
    {
        $saved = collect(json_decode((string) setting('report_sections', '[]'), true) ?: [])
            ->filter(fn ($row) => is_array($row) && isset(self::SECTIONS[$row['key'] ?? '']))
            ->keyBy('key');

        // Phần mới thêm sau khi admin đã lưu thứ tự: chèn ngay sau phần đứng trước nó trong SECTIONS (không dồn xuống cuối).
        $keys = $saved->keys()->all();
        $previous = null;
        foreach (array_keys(self::SECTIONS) as $key) {
            if (! in_array($key, $keys, true)) {
                $at = $previous === null ? 0 : array_search($previous, $keys, true) + 1;
                array_splice($keys, $at, 0, [$key]);
            }
            $previous = $key;
        }
        $no = 0;

        return array_map(function (string $key) use ($saved, &$no): array {
            [$label, $numbered, $default] = self::SECTIONS[$key];
            $row = (array) $saved->get($key, []);
            $enabled = (bool) ($row['enabled'] ?? true);
            $title = trim((string) ($row['title'] ?? '')) ?: (string) setting(self::LEGACY_TITLES[$key] ?? '', $default) ?: $default;

            return ['key' => $key, 'label' => $label, 'title' => $title, 'enabled' => $enabled, 'numbered' => $numbered,
                'no' => $enabled && $numbered ? sprintf('%02d', ++$no) : null];
        }, $keys);
    }

    /**
     * Chú thích cuối báo cáo (report_note) tách thành đoạn theo dòng trống; admin gõ nhiều đoạn (Thầy, 08/12/2026).
     *
     * @return list<string>
     */
    public static function noteParagraphs(): array
    {
        $parts = preg_split('/\R\s*\R/u', trim((string) setting('report_note'))) ?: [];

        return array_values(array_filter(array_map(fn (string $p) => trim((string) preg_replace('/\s+/u', ' ', $p)), $parts), 'strlen'));
    }

    /**
     * Phần đang hiện, theo thứ tự. Có $report (CustomerReport) thì bỏ luôn phần không có gì để hiện cho khách này
     * (không ngành, không trường, không bài "Đọc thêm" hợp mã) và đánh số lại, để số thứ tự không bị nhảy (03 → 05).
     *
     * @param  array<string, mixed>|null  $report
     * @return list<array{key: string, label: string, title: string, enabled: bool, numbered: bool, no: ?string}>
     */
    public static function visibleSections(?array $report = null): array
    {
        $sections = array_filter(self::sections(), fn (array $s) => $s['enabled']);
        if ($report === null) {
            return array_values($sections);
        }

        $sections = array_filter($sections, fn (array $s) => match ($s['key']) {
            'majors' => (bool) ($report['majors'] ?? []),
            'schools' => (bool) ($report['schools'] ?? []),
            'reads' => self::links((string) $report['code']) !== [],
            default => true,
        });
        $no = 0;
        $numbered = [];
        foreach ($sections as $s) {
            $s['no'] = $s['numbered'] ? sprintf('%02d', ++$no) : null;
            $numbered[] = $s;
        }

        return $numbered;
    }

    /**
     * Tên nhóm dùng trong báo cáo (tên dài của Thầy; admin đổi được). Trang khác vẫn dùng tên ngắn của riasec_types.
     */
    public static function groupName(string $code): string
    {
        return trim((string) setting('report_group_'.$code.'_name')) ?: (self::GROUPS[$code][0] ?? self::typeName($code));
    }

    public static function groupDescription(string $code): string
    {
        return trim((string) setting('report_group_'.$code.'_desc')) ?: (self::GROUPS[$code][1] ?? '');
    }

    /**
     * Sơ đồ 6 nhóm (khung 600 × 440, tâm 300,215): đỉnh, nhãn, icon. Vẽ bằng SVG ngay trong trang, không cần JS.
     *
     * @return array{outline: string, nodes: list<array{code: string, name: string, desc: string, color: string, icon: string, x: float, y: float, lx: float, ly: float, ix: float, iy: float, anchor: string}>}
     */
    public static function diagram(): array
    {
        $cx = 300;
        $cy = 215;
        $r = 135;
        $point = fn (int $i, float $radius) => [round($cx + $radius * cos(deg2rad(-90 + 60 * $i)), 1), round($cy + $radius * sin(deg2rad(-90 + 60 * $i)), 1)];
        $outline = [];
        $nodes = [];

        foreach (str_split(ScoringEngine::ORDER) as $i => $code) {
            [$x, $y] = $point($i, $r);
            $outline[] = $x.','.$y;
            [$lx, $ly] = $point($i, $r + 44);
            [$ix, $iy] = $point($i, $r - 58);
            $cos = cos(deg2rad(-90 + 60 * $i));
            $anchor = $cos > 0.2 ? 'start' : ($cos < -0.2 ? 'end' : 'middle');
            $nodes[] = [
                'code' => $code, 'name' => self::groupName($code), 'desc' => self::groupDescription($code),
                'color' => self::GROUPS[$code][2], 'icon' => self::GROUPS[$code][3],
                'x' => $x, 'y' => $y, 'lx' => $lx + ($anchor === 'start' ? -10 : ($anchor === 'end' ? 10 : 0)),
                'ly' => $ly + ($i === 0 ? -14 : ($i === 3 ? 4 : -6)), 'ix' => $ix - 11, 'iy' => $iy - 11, 'anchor' => $anchor,
            ];
        }

        return ['outline' => implode(' ', $outline), 'nodes' => $nodes];
    }

    /**
     * Link "Đọc thêm" hợp với mã của khách: link không chọn chữ nào thì hiện cho mọi khách;
     * có chọn (ví dụ "IS") thì chỉ hiện khi mã khách có ít nhất một chữ đó. Tối đa 6 link.
     *
     * @return list<array{tag: string, title: string, desc: string, url: string}>
     */
    public static function links(string $code): array
    {
        $rows = json_decode((string) setting('report_links', '[]'), true);

        return collect(is_array($rows) ? $rows : [])
            ->filter(fn ($row) => is_array($row) && filled($row['title'] ?? null) && preg_match('#^https?://#i', (string) ($row['url'] ?? '')))
            ->filter(function (array $row) use ($code): bool {
                $letters = array_filter(str_split(strtoupper((string) ($row['codes'] ?? ''))), fn (string $l) => str_contains(ScoringEngine::ORDER, $l));

                return $letters === [] || array_intersect($letters, str_split($code)) !== [];
            })
            ->take(6)
            ->map(fn (array $row) => ['tag' => (string) ($row['tag'] ?? ''), 'title' => (string) $row['title'], 'desc' => (string) ($row['desc'] ?? ''), 'url' => (string) $row['url']])
            ->values()->all();
    }

    /**
     * Các bước của câu khẩu hiệu ("Hiểu bản thân → Khám phá nghề nghiệp → …").
     *
     * @return list<string>
     */
    public static function sloganSteps(): array
    {
        $text = (string) setting('report_intro_slogan', 'Hiểu bản thân → Khám phá nghề nghiệp → Lựa chọn ngành học → Kiến tạo tương lai');

        return array_values(array_filter(array_map('trim', preg_split('/\s*(?:→|->|>)\s*/u', $text) ?: [])));
    }

    private static function typeName(string $code): string
    {
        self::$typeNames ??= RiasecType::query()->pluck('name', 'code')->all();

        return (string) (self::$typeNames[$code] ?? $code);
    }
}
