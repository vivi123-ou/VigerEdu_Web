<?php

namespace App\Modules\Respondent\Support;

use App\Modules\Assessment\Models\Major;
use App\Modules\Assessment\Models\TestSession;
use App\Modules\Assessment\Services\AssessmentService;
use App\Modules\Assessment\Support\Hexagon;
use App\Modules\Assessment\Support\ReportLayout;
use App\Modules\Assessment\Support\TestConfig;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Làm gì:   "Mẫu báo cáo tư vấn" 3 tầng cho tư vấn viên (cả người không chuyên), Vân chọn theo demo 03/12/2026:
 *           Tầng 1 "Đọc trong 30 giây": câu tóm tắt tự viết + 4 ô đèn (độ tin cậy, độ rõ nét, độ nhất quán, so với lần trước);
 *           Tầng 2 "Dùng khi tư vấn": lục giác có điểm, bảng 6 nhóm (điểm, mức, so với khách khác), ngành + trường, điểm cần hỏi,
 *           nhóm không nên gợi ý; Tầng 3 "Dữ liệu chi tiết": phân bố câu trả lời, điểm từng câu, thời gian từng trang, các lần làm,
 *           mã so với tất cả khách, 36 câu. KHÔNG có họ tên, email, số điện thoại (CRM đã có).
 * Ai gọi:   CounselorReportController (link có chữ ký mở từ CRM), trang admin Báo cáo nội bộ (nút mở bản tư vấn).
 * Dữ liệu:  kết quả đã lưu của lượt làm bài (qua InternalReport), số liệu chung của mọi khách (cache 6 giờ, không tên khách).
 */
final class CounselorReport
{
    /** Số bài làm tối thiểu để so với khách khác có ý nghĩa. */
    public const MIN_POPULATION = 20;

    /**
     * @return array<string, mixed>
     */
    public static function make(TestSession $session): array
    {
        $base = InternalReport::make($session);
        unset($base['customer'], $base['aiJson'], $base['crmUrl'], $base['timeline']); // hồ sơ dựng lại bên dưới

        $result = $session->result;
        $groups = $result['groups'];
        $order = $result['order'];
        $name = fn (string $g): string => ReportLayout::groupName($g);
        $population = self::population();
        $answers = $base['answers'];

        $scores = collect($order)->map(fn (string $g, int $i) => [
            'code' => $g, 'name' => $name($g), 'mean' => (float) $groups[$g]['mean'], 'band' => $groups[$g]['band'],
            'previous' => $base['scores'][$i]['previous'] ?? null, 'color' => ReportLayout::GROUPS[$g][2],
            'percentile' => self::percentile($population, $g, (float) $groups[$g]['mean']), 'top' => $i < 2,
        ])->all();

        $spread = (float) $groups[$order[0]]['mean'] - (float) $groups[$order[5]]['mean'];
        $changes = collect($scores)->filter(fn ($s) => $s['previous'] !== null)
            ->map(fn ($s) => ['code' => $s['code'], 'name' => $s['name'], 'delta' => round($s['mean'] - (float) $s['previous'], 2)])
            ->sortByDesc(fn ($c) => abs($c['delta']))->values();
        $bigChange = $changes->first(fn ($c) => abs($c['delta']) >= 0.5);

        $lights = [
            self::light('Độ tin cậy bài làm', match ($base['reliability']) {
                'Tin cậy' => ['ok', 'Cao', 'Khách trả lời nghiêm túc, thời gian hợp lý.'],
                'Cần xem lại' => ['warn', 'Trung bình', 'Có vài dấu hiệu làm vội hoặc chọn giống nhau; hỏi lại vài câu.'],
                default => ['bad', 'Thấp', 'Có dấu hiệu chọn bừa; nên mời khách làm lại trước khi tư vấn sâu.'],
            }),
            self::light('Độ rõ nét sở thích', match (true) {
                $spread >= 1.5 => ['ok', 'Rõ', 'Nhóm cao và nhóm thấp cách nhau rõ: khách biết mình thích gì.'],
                $spread >= 0.8 => ['warn', 'Vừa', 'Có thiên hướng nhưng chưa thật rõ; hỏi thêm ví dụ cụ thể.'],
                default => ['bad', 'Chưa rõ', 'Các nhóm gần bằng nhau: khách chưa định hình, nên khám phá thêm.'],
            }, 'Chênh lệch nhóm cao nhất và thấp nhất: '.InternalReport::number($spread)),
            self::light('Độ nhất quán', match ($result['consistency'] ?? null) {
                'Cao' => ['ok', 'Cao', 'Hai nhóm đầu thường đi cùng nhau.'],
                'Trung bình' => ['warn', 'Trung bình', 'Hai nhóm đầu cách một trên lục giác: hợp ngành kết hợp.'],
                default => ['bad', 'Thấp', 'Hai nhóm đầu ít gặp chung: hỏi kỹ khách nghiêng về bên nào.'],
            }),
            self::light('So với lần trước', match (true) {
                $base['previous'] === null => ['muted', 'Lần đầu', 'Chưa có lần làm trước để so sánh.'],
                $bigChange !== null => ['warn', 'Thay đổi', $bigChange['name'].' '.($bigChange['delta'] > 0 ? 'tăng' : 'giảm').' '.InternalReport::number(abs($bigChange['delta'])).' điểm.'],
                default => ['ok', 'Ổn định', 'Kết quả gần giống lần trước.'],
            }),
        ];

        $headline = 'Khách thiên về nhóm '.$name($order[0]).' ('.mb_strtolower(ReportLayout::groupDescription($order[0])).') và nhóm '
            .$name($order[1]).' ('.mb_strtolower(ReportLayout::groupDescription($order[1])).'). '
            .($lights[0]['tone'] === 'ok' ? 'Kết quả đáng tin.' : 'Kết quả cần kiểm tra lại với khách.')
            .(! empty($result['alternates']) ? ' Hai nhóm đầu khá sát nhau, nên hỏi thêm khách nghiêng về bên nào.' : '');

        $ask = [];
        if (abs((float) $groups[$order[0]]['mean'] - (float) $groups[$order[1]]['mean']) <= 0.35) {
            $ask[] = $name($order[0]).' và '.$name($order[1]).' gần nhau (cách '.InternalReport::number(abs((float) $groups[$order[0]]['mean'] - (float) $groups[$order[1]]['mean'])).'): hỏi khách thích làm việc theo hướng nào hơn.';
        }
        if ($bigChange !== null) {
            $ask[] = $bigChange['name'].' '.($bigChange['delta'] > 0 ? 'tăng' : 'giảm').' rõ so với lần trước: hỏi gần đây có trải nghiệm gì thay đổi.';
        }
        foreach ($base['flags'] as $flag) {
            $ask[] = 'Bài làm: '.mb_strtolower($flag['label']).' ('.$flag['detail'].').';
        }
        if ($spread < 0.8) {
            $ask[] = 'Sở thích chưa rõ nét: dùng câu hỏi mở về hoạt động khách thích làm nhất trong tuần.';
        }

        $low = collect($scores)->filter(fn ($s) => $s['mean'] < 3)->pluck('name')->all();

        $distribution = array_fill(1, 5, 0);
        foreach ($answers as $a) {
            if ($a['value']) {
                $distribution[$a['value']]++;
            }
        }
        $byGroup = collect($answers)->groupBy('group')->map(fn ($rows) => $rows->pluck('value')->filter()->values()->all())->all();
        $pages = collect($answers)->sortBy('order')->chunk(6)->values()
            ->map(fn ($rows, $i) => ['page' => $i + 1, 'seconds' => round($rows->sum('seconds'), 1), 'avg' => $rows->count() ? round($rows->sum('seconds') / $rows->count(), 1) : 0])->all();

        $codeShare = $population['n'] >= self::MIN_POPULATION ? round(($population['codes'][$base['customerCode']] ?? 0) / $population['n'] * 100) : null;

        // Hồ sơ học sinh (theo trang bìa SII "Report prepared for"): họ tên, ngày sinh, đối tượng, trường… Liên lạc chỉ khi đã đăng nhập Holland.
        $customer = self::customerOf($session);
        $firstName = trim((string) last(preg_split('/\s+/u', trim($customer['name'])) ?: [''])) ?: 'bạn';

        // Ngành theo 3 vùng (giống Similar / Midrange / Dissimilar của SII), theo mức khớp C (0–18).
        $zone = fn (?int $c) => match (true) {
            $c === null => 'mid', $c >= 11 => 'fit', $c >= 7 => 'mid', default => 'low',
        };
        $majors = collect($base['majors'])->map(fn (array $m) => $m + ['zone' => $zone($m['c']), 'pair' => str_starts_with((string) ($m['label'] ?? ''), 'Ngành nền')])->all();
        $lowGroups = array_slice($order, 4, 2);
        $dissimilar = Major::query()->where('is_active', true)->whereNotNull('holland_codes')->orderBy('sort_order')->get()
            ->filter(fn (Major $m) => in_array(substr((string) (($m->holland_codes ?? [])[0] ?? ''), 0, 1), $lowGroups, true))
            ->take(5)->map(fn (Major $m) => ['name' => $m->name_vi, 'code' => ($m->holland_codes ?? [])[0] ?? ''])->values()->all();

        // Tóm tắt câu trả lời theo nhóm (giống Response Summary của SII): % số câu ở mỗi mức sao.
        $responseSummary = collect($order)->map(function (string $g) use ($byGroup) {
            $values = $byGroup[$g] ?? [];
            $count = max(1, count($values));

            return ['code' => $g, 'pct' => array_map(fn (int $star) => (int) round(count(array_filter($values, fn ($v) => (int) $v === $star)) / $count * 100), [5, 4, 3, 2, 1])];
        })->all();
        $total = max(1, array_sum($distribution));

        $script = strtr((string) setting('counsel_opening_script', 'Chào anh / chị, em là chuyên viên tư vấn của VIGER EDU. Em đã xem kết quả trắc nghiệm Holland của {ten}: {ten} nổi bật ở nhóm {nhom1} và {nhom2}. Những ngành như {nganh} khá hợp với sở thích này. Em muốn hỏi thêm vài điều để gợi ý ngành và trường tại Đức sát hơn ạ.'), [
            '{ten}' => $firstName, '{nhom1}' => $name($order[0]), '{nhom2}' => $name($order[1]),
            '{nganh}' => collect($majors)->where('zone', 'fit')->take(2)->pluck('name_vi')->implode(', ') ?: (collect($majors)->first()['name_vi'] ?? 'các ngành gợi ý'),
        ]);

        return $base + [
            'customer' => $customer,
            'themes' => collect($order)->map(fn (string $g) => ['code' => $g, 'name' => $name($g), 'color' => ReportLayout::GROUPS[$g][2]] + self::themeColumns($g))->all(),
            'majorsZoned' => $majors,
            'dissimilar' => $dissimilar,
            'lowGroups' => array_map($name, $lowGroups),
            'responseSummary' => $responseSummary,
            // Tên 5 mức sao (Hoàn toàn giống tôi … Hoàn toàn không giống tôi), từ 5 sao xuống 1 sao, để bảng không ghi "5 sao" khó hiểu.
            'facets' => self::facets($answers, $order, $groups, $name),
            'likert' => array_reverse(array_values((array) (app(AssessmentService::class)->settingsFor($session)['likert_labels'] ?? []))),
            'distributionPct' => array_map(fn (int $star) => (int) round(($distribution[$star] ?? 0) / $total * 100), [5, 4, 3, 2, 1]),
            'openingScript' => $script,
            'headline' => $headline,
            'lights' => $lights,
            'scoresDetailed' => $scores,
            'hexagonLabeled' => Hexagon::make($groups, array_slice($order, 0, 2), fn (string $g) => ''),
            'spread' => $spread,
            'changes' => $changes->all(),
            'ask' => $ask,
            'avoid' => $low,
            'distribution' => $distribution,
            'byGroup' => $byGroup,
            'pages' => $pages,
            'population' => $population['n'],
            'codeShare' => $codeShare,
            'attemptsList' => self::attempts($session),
        ];
    }

    /** Mô tả 6 nhóm theo 4 cột (theo bảng Theme Descriptions của SII); admin sửa ở trang "Mẫu báo cáo tư vấn". */
    public const THEMES = [
        'R' => ['Máy móc, công cụ, thể thao, làm việc ngoài trời', 'Vận hành thiết bị, lắp ráp, sửa chữa, xây dựng', 'Khéo tay, hiểu cơ khí, phối hợp tay – mắt', 'Thực tế, bền bỉ, thích kết quả nhìn thấy được'],
        'I' => ['Khoa học, y học, toán, nghiên cứu', 'Thí nghiệm, phân tích, giải bài toán khó, đọc tài liệu', 'Tư duy logic, toán, nghiên cứu, viết báo cáo', 'Tò mò, độc lập, ham học hỏi'],
        'A' => ['Thể hiện bản thân, nghệ thuật, thiết kế, văn hóa', 'Sáng tác, vẽ, viết, biểu diễn, thiết kế', 'Sáng tạo, thẩm mỹ, diễn đạt ý tưởng', 'Cái đẹp, sự độc đáo, tự do'],
        'S' => ['Con người, làm việc nhóm, giúp đỡ cộng đồng', 'Dạy học, chăm sóc, tư vấn, hướng dẫn', 'Giao tiếp, lắng nghe, thấu hiểu người khác', 'Hợp tác, vị tha, phục vụ người khác'],
        'E' => ['Kinh doanh, lãnh đạo, chính trị, khởi nghiệp', 'Bán hàng, quản lý, thuyết phục, đàm phán', 'Thuyết trình, tạo động lực, ra quyết định', 'Thành công, địa vị, dám chấp nhận rủi ro'],
        'C' => ['Tổ chức, dữ liệu, kế toán, quy trình', 'Lập kế hoạch, sắp xếp hồ sơ, xử lý số liệu, dùng phần mềm', 'Cẩn thận, chính xác, làm việc với số', 'Ổn định, trật tự, đúng quy định'],
    ];

    /**
     * @return array{interests: string, activities: string, skills: string, values: string}
     */
    public static function themeColumns(string $code): array
    {
        $keys = ['interests', 'activities', 'skills', 'values'];
        $out = [];
        foreach ($keys as $i => $key) {
            $out[$key] = trim((string) setting("counsel_theme_{$code}_{$key}")) ?: (self::THEMES[$code][$i] ?? '');
        }

        return $out;
    }

    /**
     * Lĩnh vực hứng thú cụ thể (theo Basic Interest Scales của SII): điểm trung bình của từng chủ đề (facet) trong 36 câu,
     * gom theo nhóm (nhóm điểm cao đứng trước), kèm 5 lĩnh vực thích nhất và 3 lĩnh vực ít thích nhất.
     * Mỗi lĩnh vực chỉ có 1–2 câu trong một lượt làm bài, nên dùng để gợi ý câu hỏi, không dùng để kết luận.
     *
     * @param  list<array<string, mixed>>  $answers
     * @param  list<string>  $order
     * @param  array<string, array<string, mixed>>  $groups
     * @return array{groups: list<array<string, mixed>>, top: list<array<string, mixed>>, least: list<array<string, mixed>>}
     */
    private static function facets(array $answers, array $order, array $groups, callable $name): array
    {
        $bands = collect(TestConfig::get('bands') ?? [])->sortBy('max')->values();
        $band = fn (float $mean): string => (string) ($bands->first(fn ($b) => $mean <= (float) $b['max'])['label'] ?? '');

        $all = collect($answers)->filter(fn ($a) => $a['value'] && filled($a['facet']))
            ->groupBy(fn ($a) => $a['group'].'|'.$a['facet'])
            ->map(function ($rows, string $key) use ($band) {
                [$group, $facet] = explode('|', $key, 2);
                $mean = round($rows->avg('value'), 2);

                return ['group' => $group, 'name' => $facet, 'mean' => $mean, 'count' => $rows->count(), 'band' => $band($mean)];
            })->values();

        $byGroup = collect($order)->map(fn (string $g) => [
            'code' => $g, 'name' => $name($g), 'color' => ReportLayout::GROUPS[$g][2], 'band' => $groups[$g]['band'],
            'items' => $all->where('group', $g)->sortByDesc('mean')->values()->all(),
        ])->all();
        $rank = array_flip($order);
        $sorted = $all->sortBy(fn ($f) => [-$f['mean'], $rank[$f['group']]])->values();

        return [
            'groups' => $byGroup,
            'top' => $sorted->take(5)->all(),
            'least' => $sorted->reverse()->take(3)->values()->all(),
        ];
    }

    /**
     * Hồ sơ học sinh cho trang bìa: họ tên, ngày sinh (tuổi), đối tượng, các ô khác (trường, tỉnh); liên lạc để trang quyết định hiện hay không.
     *
     * @return array<string, mixed>
     */
    private static function customerOf(TestSession $session): array
    {
        $customer = InternalReport::customer($session);
        $birth = $session->respondent?->birth_date;
        $customer['age'] = $birth && strlen((string) $birth) === 10 ? Carbon::parse($birth)->age : null;
        $customer['source'] = $session->utm['utm_source'] ?? null;

        return $customer;
    }

    /**
     * Số liệu chung của mọi khách đã nhập mã: điểm từng nhóm (đã sắp) và số khách theo mã 2 chữ. Cache 6 giờ cho nhẹ.
     *
     * @return array{n: int, groups: array<string, list<float>>, codes: array<string, int>}
     */
    public static function population(): array
    {
        return Cache::remember('holland.population', now()->addHours(6), function (): array {
            $groups = array_fill_keys(str_split('RIASEC'), []);
            $codes = [];
            $n = 0;
            TestSession::query()->whereNotNull('verified_at')->whereNotNull('result')->select(['id', 'result'])
                ->chunkById(500, function ($sessions) use (&$groups, &$codes, &$n): void {
                    foreach ($sessions as $s) {
                        $n++;
                        foreach (($s->result['groups'] ?? []) as $g => $data) {
                            $groups[$g][] = (float) ($data['mean'] ?? 0);
                        }
                        $code = (string) ($s->result['customer']['code'] ?? '');
                        $codes[$code] = ($codes[$code] ?? 0) + 1;
                    }
                });
            foreach ($groups as &$list) {
                sort($list);
            }

            return ['n' => $n, 'groups' => $groups, 'codes' => $codes];
        });
    }

    /**
     * Phần trăm khách có điểm nhóm thấp hơn khách này; null khi chưa đủ dữ liệu.
     *
     * @param  array{n: int, groups: array<string, list<float>>}  $population
     */
    private static function percentile(array $population, string $group, float $mean): ?int
    {
        $list = $population['groups'][$group] ?? [];
        if (count($list) < self::MIN_POPULATION) {
            return null;
        }
        $below = count(array_filter($list, fn (float $v) => $v < $mean));

        return (int) round($below / count($list) * 100);
    }

    /**
     * @param  array{0: string, 1: string, 2: string}  $state  [màu, kết luận, giải thích]
     * @return array{title: string, tone: string, value: string, text: string, extra: ?string}
     */
    private static function light(string $title, array $state, ?string $extra = null): array
    {
        return ['title' => $title, 'tone' => $state[0], 'value' => $state[1], 'text' => $state[2], 'extra' => $extra];
    }

    /**
     * Các lần làm bài của cùng khách (ngày, mã, điểm 6 nhóm) để vẽ đường theo thời gian.
     *
     * @return list<array{date: string, code: string, current: bool, means: array<string, float>}>
     */
    private static function attempts(TestSession $session): array
    {
        $respondent = $session->respondent;
        $list = $respondent ? $respondent->testSessions()->whereNotNull('verified_at')->orderBy('verified_at')->get(['id', 'verified_at', 'code3', 'result']) : collect([$session]);

        return $list->map(fn (TestSession $s) => [
            'date' => $s->verified_at?->format('d/m/Y') ?? '', 'code' => (string) ($s->code3 ?? ($s->result['code3'] ?? '')),
            'current' => $s->id === $session->id,
            'means' => collect($s->result['groups'] ?? [])->map(fn ($g) => (float) ($g['mean'] ?? 0))->all(),
        ])->values()->all();
    }
}
