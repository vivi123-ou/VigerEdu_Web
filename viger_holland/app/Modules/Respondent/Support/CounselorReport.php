<?php

namespace App\Modules\Respondent\Support;

use App\Modules\Assessment\Models\TestSession;
use App\Modules\Assessment\Support\Hexagon;
use App\Modules\Assessment\Support\ReportLayout;
use Illuminate\Support\Facades\Cache;

/**
 * Làm gì:   "Báo cáo tư vấn" 3 tầng cho tư vấn viên (cả người không chuyên), Vân chọn theo demo 03/12/2026:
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
        unset($base['customer'], $base['aiJson'], $base['crmUrl'], $base['timeline']);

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

        return $base + [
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
