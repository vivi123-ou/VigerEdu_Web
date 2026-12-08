<?php

namespace App\Modules\Assessment\Support;

use App\Modules\Assessment\Models\CodeOverride;
use App\Modules\Assessment\Models\Major;
use App\Modules\Assessment\Models\Occupation;
use App\Modules\Assessment\Models\RiasecPair;
use App\Modules\Assessment\Models\RiasecType;
use App\Modules\Assessment\Models\TestSession;
use App\Modules\Assessment\Models\ThirdLetter;
use App\Modules\Assessment\Services\ScoringEngine;
use App\Modules\Schools\Models\School;
use App\Modules\Schools\Models\SchoolProgram;
use Illuminate\Support\Carbon;

/**
 * Làm gì:   Dữ liệu cho báo cáo đầy đủ của khách (bản External) từ kết quả đã lưu của lượt làm bài:
 *           mã khách được thấy (2 chữ, 3 chữ khi đủ điều kiện), giải thích từng nhóm và khi hai nhóm kết hợp,
 *           hình lục giác, mức độ quan tâm 6 nhóm (nhãn chữ, không hiện điểm số), ngành gợi ý kèm lý do và nghề tham khảo.
 *           Không có họ tên, không có % , không có mã 3 chữ khi khách chưa đủ điều kiện.
 * Ai gọi:   ReportController::show().
 * Dữ liệu:  test_sessions.result, riasec_types, riasec_pairs, third_letters, code_overrides, majors, occupations,
 *           school_programs (vài trường tham khảo, chỉ trường đã kiểm tra); cài đặt report_*.
 */
final class CustomerReport
{
    /**
     * @return array<string, mixed>
     */
    public static function make(TestSession $session): array
    {
        $result = $session->result;
        $code = (string) $result['customer']['code'];
        $letters = str_split($code);
        $groups = $result['groups'];
        $order = $result['order'];
        $types = RiasecType::query()->get()->keyBy('code');
        // Tên dài của Thầy (ví dụ "Nghiên cứu – Khám phá"), chỉ dùng trong báo cáo; admin đổi ở "Báo cáo khách".
        $name = fn (string $g): string => ReportLayout::groupName($g);
        $pair = RiasecPair::query()->where('pair', RiasecPair::keyFor($letters[0], $letters[1]))->first();
        $distance = ScoringEngine::hexDistance($letters[0], $letters[1]);

        $fill = fn (?string $text): string => strtr((string) $text, [
            '{nhom1}' => $name($letters[0]), '{nhom2}' => $name($letters[1]), '{ma}' => $code,
        ]);

        $explain = [];
        foreach (array_slice($letters, 0, 2) as $i => $g) {
            $explain[] = [
                'heading' => $fill(setting($i === 0 ? 'report_first_heading' : 'report_second_heading', $i === 0 ? 'Nhóm nổi bật nhất' : 'Nhóm thứ hai')).': '.$name($g).' ('.$g.')',
                'text' => $types[$g]->description ?? setting('group_desc_'.$g),
            ];
        }

        $third = null;
        if (count($letters) === 3) {
            $letter = ThirdLetter::query()->where('code', $letters[2])->first();
            $override = CodeOverride::query()->where('code', $code)->first();
            $third = [
                'heading' => $fill(setting('report_third_heading', 'Chữ thứ ba')).': '.$name($letters[2]).' ('.$letters[2].')',
                // Ưu tiên: đoạn riêng của đúng mã 3 chữ (code_overrides) → đoạn "Chữ thứ ba" của nhóm → câu mẫu trong cài đặt.
                'text' => $override?->interpretation ?: $letter?->description ?: strtr((string) setting('report_third_text', ''), [
                    '{nhom3}' => $name($letters[2]),
                    '{chuyen_sau}' => (string) ($letter?->specialty_vi ?: $letter?->specialty_de),
                    '{ky_nang}' => (string) ($letter?->skills ?? ''),
                ]),
            ];
        }

        $combine = $pair?->description ?: $fill(setting('report_relation_'.$distance));

        $scale = [];
        foreach ($order as $i => $g) {
            $scale[] = [
                'code' => $g, 'name' => $name($g), 'band' => $groups[$g]['band'], 'color' => ReportLayout::GROUPS[$g][2] ?? '#334155',
                'width' => (int) round(max(0, min(5, $groups[$g]['mean'])) / 5 * 100), 'top' => $i < 2,
            ];
        }

        return [
            'code' => $code,
            'letters' => array_slice($letters, 0, 2),
            'completed_at' => $session->completed_at,
            'names' => array_map($name, array_slice($letters, 0, 2)),
            'opening' => $fill(setting('report_opening')),
            'explain' => $explain,
            'third' => $third,
            'combine' => $combine,
            'hexagon' => Hexagon::make($groups, array_slice($letters, 0, 2), fn (string $g): string => ''),
            'scale' => $scale,
            'ticks' => array_column(TestConfig::get('bands') ?? [], 'label'),
            'majors' => self::majors($result['customer']['majors'] ?? [], implode(' và ', array_map($name, array_slice($letters, 0, 2))), $fill),
            'schools' => self::schools($result['customer']['majors'] ?? []),
            'previous' => self::previous($session),
        ];
    }

    /**
     * Email này đã có báo cáo từ lần làm trước (Thầy yêu cầu 04/12/2026): ngày lần gần nhất và số lần trước đó.
     * Chỉ tính sau khi khách đã mở báo cáo (đã nhập đúng mã, hoặc làm tại văn phòng), nên không lộ cho người gõ thử email.
     *
     * @return array{date: string, count: int}|null
     */
    private static function previous(TestSession $session): ?array
    {
        if ($session->respondent_id === null) {
            return null;
        }

        $earlier = TestSession::query()->where('respondent_id', $session->respondent_id)->whereKeyNot($session->id)
            ->whereNotNull('verified_at')->where('verified_at', '<=', $session->verified_at ?? now());
        $last = (clone $earlier)->latest('verified_at')->value('verified_at');

        return $last === null ? null : [
            'date' => Carbon::parse($last)->timezone(config('app.timezone'))->format('d/m/Y'),
            'count' => $earlier->count(),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $rows  ngành khách được thấy (đã lọc lúc chấm)
     * @return list<array{name_vi: string, name_de: ?string, routes: ?string, label: string, level: int, why: string, occupations: list<string>, jobs: list<array{name: string, tasks: ?string}>, schools: list<string>}>
     */
    private static function majors(array $rows, string $pairName, callable $fill): array
    {
        $schoolsPerMajor = max(0, min(5, (int) setting('report_schools_per_major', '3')));
        $models = Major::query()->whereIn('code', array_column($rows, 'id'))
            ->with(['occupations', 'programs' => fn ($query) => $query->where('is_verified', true)->orderBy('id')->with('school')])
            ->get()->keyBy('code');
        $perMajor = max(0, (int) setting('report_occupations_per_major', '3'));

        return array_map(function (array $row) use ($models, $pairName, $fill, $perMajor, $schoolsPerMajor): array {
            $isPair = ($row['source'] ?? null) === 'pair';
            $major = $models[$row['id']] ?? null;
            $jobs = $major
                ? $major->occupations->where('is_active', true)->take($perMajor)
                    ->map(fn (Occupation $o) => ['name' => self::occupationName($o), 'tasks' => filled($o->tasks) ? trim((string) $o->tasks) : null])
                    ->filter(fn (array $job) => $job['name'] !== '')->values()->all()
                : [];

            return [
                'name_vi' => (string) $row['name_vi'],
                'name_de' => $row['name_de'] ?? null,
                // Loại trường (Uni, HAW…) chỉ hiện khi ngành đã kiểm tra nguồn chính thức; dữ liệu chưa kiểm tra có ghi chú nội bộ như "Cần tra".
                'routes' => $major?->is_verified ? $major->routes : null,
                'label' => $isPair ? (string) setting('result_pair_label', 'Gợi ý chính') : (string) $row['label'],
                'level' => $isPair ? 1 : (str_contains(mb_strtolower((string) $row['label']), 'nhiều') ? 2 : 3),
                'why' => $isPair
                    ? strtr((string) setting('report_why_pair', 'Ngành nền của cặp {cap}.'), ['{cap}' => $pairName])
                    : $fill(setting('report_why_catalog', 'Mã Holland của ngành gần với sở thích của bạn.')),
                'occupations' => array_column($jobs, 'name'),
                // Nghề kèm công việc điển hình (Thầy yêu cầu 08/12/2026); admin sửa ở "Ngành học & nghề gợi ý" > Nghề.
                'jobs' => $jobs,
                // Vài trường tham khảo (chỉ trường đã kiểm tra link ở "Ngành của trường"), Thầy yêu cầu 03/12/2026.
                'schools' => $major && $schoolsPerMajor > 0
                    ? $major->programs->filter(fn (SchoolProgram $p) => $p->school !== null && ! $p->school->is_hidden)
                        ->unique('school_id')->take($schoolsPerMajor)
                        ->map(fn (SchoolProgram $p) => self::schoolName($p->school))->values()->all()
                    : [],
            ];
        }, $rows);
    }

    /**
     * Mục "Các trường đại học gợi ý phù hợp" (Thầy yêu cầu 08/12/2026): gộp theo trường các ngành khách được gợi ý.
     * Chỉ lấy dòng "Ngành của trường" đã kiểm tra link, trường không bị ẩn. Trường dạy nhiều ngành của khách xếp trước,
     * bằng nhau thì theo thứ tự ngành trong báo cáo. Tối đa report_schools_max trường (0 = ẩn mục).
     * Link: trang web chính thức của trường, chưa có thì trang chương trình đã kiểm tra.
     *
     * @param  list<array<string, mixed>>  $rows  ngành khách được thấy
     * @return list<array{name: string, city: ?string, majors: list<string>, url: ?string}>
     */
    private static function schools(array $rows): array
    {
        $max = max(0, min(20, (int) setting('report_schools_max', '6')));
        if ($max === 0 || $rows === []) {
            return [];
        }

        $order = array_flip(array_column($rows, 'id'));
        $names = array_column($rows, 'name_vi', 'id');
        $programs = SchoolProgram::query()->where('is_verified', true)
            ->whereHas('major', fn ($query) => $query->whereIn('code', array_keys($order)))
            ->whereHas('school', fn ($query) => $query->where('is_hidden', false))
            ->with(['school', 'major'])->orderBy('id')->get();

        return $programs->groupBy('school_id')
            ->map(function ($group): array {
                /** @var SchoolProgram $first */
                $first = $group->first();
                $codes = $group->pluck('major.code')->unique()->values()->all();

                return ['school' => $first->school, 'codes' => $codes, 'program_url' => $group->pluck('url')->map(fn ($url) => self::webLink($url))->filter()->first()];
            })
            ->sortBy([
                fn (array $a, array $b) => count($b['codes']) <=> count($a['codes']),
                fn (array $a, array $b) => min(array_map(fn ($c) => $order[$c], $a['codes'])) <=> min(array_map(fn ($c) => $order[$c], $b['codes'])),
            ])
            ->take($max)
            ->map(function (array $item) use ($order, $names): array {
                $codes = $item['codes'];
                usort($codes, fn ($a, $b) => $order[$a] <=> $order[$b]);
                $school = $item['school'];

                return [
                    'name' => (string) ($school->display_name ?: $school->short_name ?: $school->name),
                    'city' => filled($school->city) ? (string) $school->city : null,
                    'majors' => array_map(fn ($c) => (string) $names[$c], $codes),
                    'url' => self::webLink($school->website) ?? $item['program_url'],
                ];
            })
            ->values()->all();
    }

    /**
     * Link web bấm được: giữ http(s)://, thêm https:// cho dạng www.truong.de; còn lại (trống, javascript:…) bỏ.
     */
    private static function webLink(?string $url): ?string
    {
        $url = trim((string) $url);
        if (preg_match('#^https?://[^\s]+$#i', $url) === 1) {
            return $url;
        }

        return preg_match('#^[a-z0-9-]+(\.[a-z0-9-]+)+(/[^\s]*)?$#i', $url) === 1 ? 'https://'.$url : null;
    }

    /**
     * Tên trường cho khách: tên quen gọi (ví dụ RWTH Aachen) kèm thành phố khi tên chưa có thành phố.
     */
    public static function schoolName(School $school): string
    {
        $name = (string) ($school->display_name ?: $school->short_name ?: $school->name);

        return filled($school->city) && ! str_contains($name, (string) $school->city) ? $name.' ('.$school->city.')' : $name;
    }

    /**
     * Tên nghề cho khách: "Tiếng Việt (Tiếng Đức)", ví dụ "Nhà nghiên cứu tâm lý học (Psychologieforscher)" (Vân chốt 18/11).
     * Chưa có tên tiếng Việt thì dùng tên tiếng Đức / tiếng Anh.
     */
    public static function occupationName(Occupation $occupation): string
    {
        if (filled($occupation->name_vi)) {
            return $occupation->name_vi.(filled($occupation->name_de) ? ' ('.$occupation->name_de.')' : '');
        }

        return (string) ($occupation->name_de ?: $occupation->name_en);
    }
}
