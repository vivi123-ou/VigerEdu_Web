{{--
    Báo cáo tư vấn 3 tầng (Vân chọn theo demo 03/12/2026). Mở bằng link có chữ ký từ CRM, không cần đăng nhập Holland.
    Không họ tên, email, số điện thoại. Mỗi biểu đồ có câu hỏi + "Cách đọc"; thuật ngữ có "?" giải thích.
    Biến: $r (App\Modules\Respondent\Support\CounselorReport::make).
--}}
@php
    use App\Modules\Respondent\Support\InternalReport;
    $n = fn ($v) => InternalReport::number((float) $v);
    $hex = $r['hexagonLabeled'];
    $maxDist = max(1, max($r['distribution']));
    $maxPage = max(1, collect($r['pages'])->max('seconds'));
    $order = str_split(\App\Modules\Assessment\Services\ScoringEngine::ORDER);
    $byCode = collect($r['scoresDetailed'])->keyBy('code');
    $copy = $r['headline']."\n".collect($r['ask'])->map(fn ($a) => '- '.$a)->implode("\n");
@endphp
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Báo cáo tư vấn {{ $r['reportCode'] }} – {{ setting('brand_title', 'VIGER EDU') }}</title>
    @include('partials.fonts')
    <link rel="stylesheet" href="{{ asset('css/tu-van.css') }}">
</head>
<body>
<main class="tv">
    <header class="tv-top">
        <div class="tv-brand">
            <img src="{{ media_url(setting('logo_path', 'img/logo.png')) }}" alt="" width="36" height="36">
            <div><b>Báo cáo tư vấn · Holland</b><small>Chỉ đọc · không có thông tin liên lạc (xem ở CRM)</small></div>
        </div>
        <div class="tv-meta">
            Mã báo cáo <b>{{ $r['reportCode'] }}</b><br>
            Làm bài {{ $r['session']->verified_at?->format('d/m/Y') }} · lần thứ {{ $r['attempt'] }} / {{ $r['attemptCount'] }}
            <div class="tv-actions">
                <button type="button" data-copy="{{ $copy }}">Sao chép tóm tắt</button>
                <button type="button" onclick="window.print()">In</button>
            </div>
        </div>
    </header>

    {{-- TẦNG 1 --}}
    <section class="tv-layer">
        <h2 class="tv-layer__title"><span>1</span> Đọc trong 30 giây</h2>
        <div class="tv-code">
            <div>Mã đầy đủ <b class="tv-code__big">{{ $r['code3'] }}</b> <span class="tv-muted">· khách thấy {{ $r['customerCode'] }}</span>
                @if ($r['alternates'])<span class="tv-muted"> · mã thay thế {{ implode(', ', $r['alternates']) }}</span>@endif
            </div>
        </div>
        <p class="tv-headline">{{ $r['headline'] }}</p>
        <div class="tv-lights">
            @foreach ($r['lights'] as $light)
                <div class="tv-light tv-light--{{ $light['tone'] }}">
                    <small>{{ $light['title'] }}</small>
                    <b>{{ $light['value'] }}</b>
                    <span>{{ $light['text'] }}</span>
                    @if ($light['extra'])<em>{{ $light['extra'] }}</em>@endif
                </div>
            @endforeach
        </div>
    </section>

    {{-- TẦNG 2 --}}
    <section class="tv-layer">
        <h2 class="tv-layer__title"><span>2</span> Dùng khi tư vấn</h2>
        <div class="tv-grid2">
            <div class="tv-card">
                <h3>Khách thích nhóm nào nhất?</h3>
                <svg viewBox="-80 -15 460 330" width="100%" role="img" aria-label="Lục giác 6 nhóm có điểm">
                    <polygon points="{{ $hex['outline'] }}" fill="#fff" stroke="#CFD6DE"/>
                    <polygon points="{{ $hex['mid'] }}" fill="none" stroke="#E3E7EC" stroke-dasharray="3 4"/>
                    @foreach ($hex['axes'] as [$x, $y])<line x1="150" y1="150" x2="{{ $x }}" y2="{{ $y }}" stroke="#EEF1F4"/>@endforeach
                    @if ($r['previous'])
                        <polygon points="{{ $r['previous']['polygon'] }}" fill="none" stroke="#9AA7B6" stroke-width="1.5" stroke-dasharray="4 4"/>
                    @endif
                    <polygon points="{{ $hex['polygon'] }}" fill="rgba(193,18,31,.12)" stroke="#C1121F" stroke-width="2"/>
                    @foreach ($hex['labels'] as $i => [, $x, $y, $anchor])
                        @php($s = $byCode[$order[$i]])
                        <text x="{{ $x }}" y="{{ $y }}" text-anchor="{{ $anchor }}" class="tv-hex__label" fill="{{ $s['color'] }}">{{ $s['code'] }} · {{ $n($s['mean']) }}</text>
                    @endforeach
                </svg>
                <p class="tv-read">Cách đọc: càng ra xa tâm, khách càng thích nhóm đó (thang 1–5).@if ($r['previous']) Đường chấm là lần trước ({{ $r['previous']['date']?->format('d/m/Y') }}).@endif</p>
            </div>
            <div class="tv-card">
                <h3>Điểm 6 nhóm so với khách khác <span class="tv-q" title="Điểm trung bình các câu của nhóm (1–5). 'Cao hơn x% khách' so với mọi khách đã làm bài.">?</span></h3>
                <table class="tv-table">
                    <thead><tr><th>Nhóm</th><th class="num">Điểm</th><th class="num">Lần trước</th><th>Mức</th><th>So với khách khác</th></tr></thead>
                    <tbody>
                        @foreach ($r['scoresDetailed'] as $s)
                            <tr @class(['is-top' => $s['top']])>
                                <td><span class="tv-dot" style="background:{{ $s['color'] }}">{{ $s['code'] }}</span>{{ $s['name'] }}</td>
                                <td class="num"><b>{{ $n($s['mean']) }}</b></td>
                                <td class="num tv-muted">
                                    @if ($s['previous'] !== null)
                                        {{ $n($s['previous']) }}
                                        @php($d = $s['mean'] - $s['previous'])
                                        <span class="{{ $d >= 0 ? 'tv-up' : 'tv-down' }}">{{ $d >= 0 ? '▲' : '▼' }}</span>
                                    @else — @endif
                                </td>
                                <td>{{ $s['band'] }}</td>
                                <td>{{ $s['percentile'] !== null ? 'cao hơn '.$s['percentile'].'% khách' : 'chưa đủ dữ liệu' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                @if ($r['population'] < \App\Modules\Respondent\Support\CounselorReport::MIN_POPULATION)
                    <p class="tv-read">So sánh với khách khác hiện khi có từ {{ \App\Modules\Respondent\Support\CounselorReport::MIN_POPULATION }} bài làm (hiện {{ $r['population'] }}).</p>
                @endif
            </div>
        </div>

        <div class="tv-card">
            <h3>Ngành gợi ý <span class="tv-q" title="Mức khớp (chỉ số C, 0–18): mã Holland của ngành giống mã của khách đến đâu; càng cao càng hợp. Khách chỉ thấy nhãn chữ, không thấy số.">?</span></h3>
            <div class="tv-scroll">
                <table class="tv-table">
                    <thead><tr><th>#</th><th>Ngành</th><th class="num">Mức khớp</th><th>Khách thấy</th><th>Nghề liên quan</th><th>Trường có ngành</th></tr></thead>
                    <tbody>
                        @foreach ($r['majors'] as $m)
                            @if ($loop->index === 8)
                                </tbody><tbody class="tv-more" data-more hidden>
                            @endif
                            <tr>
                                <td>{{ $m['rank'] }}</td>
                                <td><b>{{ $m['name_vi'] }}</b><small>{{ collect([$m['name_de'], $m['code']])->filter()->implode(' · ') }}</small></td>
                                <td class="num">{{ $m['c'] ?? '—' }}</td>
                                <td>@if ($m['shown'])<span class="tv-badge">{{ $m['label'] }}</span>@else<span class="tv-muted">Không thấy</span>@endif</td>
                                <td>{{ $m['occupations'] ?: '—' }}</td>
                                <td>{{ $m['schools_total'] ? implode(', ', $m['schools']).($m['schools_total'] > count($m['schools']) ? ' +'.($m['schools_total'] - count($m['schools'])) : '') : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if (count($r['majors']) > 8)
                <button type="button" class="tv-link" onclick="this.previousElementSibling.querySelector('[data-more]').hidden=false;this.remove()">Xem thêm {{ count($r['majors']) - 8 }} ngành khác (khách không thấy)</button>
            @endif
        </div>

        <div class="tv-grid2">
            <div class="tv-card tv-card--warn">
                <h3>Điểm cần hỏi thêm</h3>
                @if ($r['ask'])
                    <ul>@foreach ($r['ask'] as $a)<li>{{ $a }}</li>@endforeach</ul>
                @else
                    <p class="tv-muted">Không có điểm bất thường; tư vấn theo 2 nhóm nổi bật.</p>
                @endif
            </div>
            <div class="tv-card">
                <h3>Không nên gợi ý</h3>
                @if ($r['avoid'])
                    <p>Khách ít quan tâm: <b>{{ implode(', ', $r['avoid']) }}</b>. Tránh gợi ý ngành thiên hẳn về các nhóm này.</p>
                @else
                    <p class="tv-muted">Không có nhóm nào dưới mức trung bình.</p>
                @endif
            </div>
        </div>
    </section>

    {{-- TẦNG 3 --}}
    <details class="tv-layer tv-layer--details">
        <summary class="tv-layer__title"><span>3</span> Dữ liệu chi tiết <small>(bấm để mở)</small></summary>
        <div class="tv-grid2">
            <div class="tv-card">
                <h3>Khách có trả lời nghiêm túc không?</h3>
                <svg viewBox="0 0 320 160" width="100%" role="img" aria-label="Phân bố câu trả lời">
                    @foreach ($r['distribution'] as $star => $count)
                        @php($h = round($count / $maxDist * 110))
                        <rect x="{{ 20 + ($star - 1) * 60 }}" y="{{ 130 - $h }}" width="40" height="{{ $h }}" rx="3" fill="{{ $star >= 4 ? '#C1121F' : '#9AA7B6' }}"/>
                        <text x="{{ 40 + ($star - 1) * 60 }}" y="{{ 124 - $h }}" text-anchor="middle" class="tv-svg-b">{{ $count }}</text>
                        <text x="{{ 40 + ($star - 1) * 60 }}" y="150" text-anchor="middle" class="tv-svg-s">{{ $star }} sao</text>
                    @endforeach
                </svg>
                <p class="tv-read">Cách đọc: gần như toàn 3 sao = né trả lời; toàn 5 sao = dễ dãi. Phân bố trải đều là tốt.</p>
            </div>
            <div class="tv-card">
                <h3>Sở thích trong từng nhóm có chắc chắn không?</h3>
                <svg viewBox="0 0 330 160" width="100%" role="img" aria-label="Điểm từng câu theo nhóm">
                    @foreach ([1, 2, 3, 4, 5] as $v)<text x="6" y="{{ 134 - ($v - 1) * 28 }}" class="tv-svg-s">{{ $v }}</text>@endforeach
                    @foreach ($order as $i => $g)
                        @php($x = 40 + $i * 50)
                        <line x1="{{ $x }}" y1="10" x2="{{ $x }}" y2="132" stroke="#EEF1F4"/>
                        @foreach ($r['byGroup'][$g] ?? [] as $k => $v)
                            <circle cx="{{ $x - 10 + $k * 4 }}" cy="{{ 130 - ($v - 1) * 28 }}" r="3.5" fill="{{ $byCode[$g]['color'] }}" opacity=".85"/>
                        @endforeach
                        <text x="{{ $x }}" y="152" text-anchor="middle" class="tv-svg-b">{{ $g }}</text>
                    @endforeach
                </svg>
                <p class="tv-read">Cách đọc: mỗi chấm là một câu (1–5 sao). Chấm trong một nhóm dàn trải = khách chưa chắc chắn về nhóm đó.</p>
            </div>
            <div class="tv-card">
                <h3>Khách có làm vội trang nào không?</h3>
                <svg viewBox="0 0 320 160" width="100%" role="img" aria-label="Thời gian từng trang">
                    @foreach ($r['pages'] as $p)
                        @php($h = round($p['seconds'] / $maxPage * 110))
                        <rect x="{{ 20 + ($p['page'] - 1) * 50 }}" y="{{ 130 - $h }}" width="34" height="{{ $h }}" rx="3" fill="{{ $p['avg'] < 2 ? '#C1121F' : '#12263F' }}"/>
                        <text x="{{ 37 + ($p['page'] - 1) * 50 }}" y="{{ 124 - $h }}" text-anchor="middle" class="tv-svg-s">{{ $n($p['seconds']) }}s</text>
                        <text x="{{ 37 + ($p['page'] - 1) * 50 }}" y="150" text-anchor="middle" class="tv-svg-s">Trang {{ $p['page'] }}</text>
                    @endforeach
                </svg>
                <p class="tv-read">Cách đọc: cột đỏ = trung bình dưới 2 giây / câu, có thể đã đọc lướt. @if ($r['duration'])Tổng thời gian: {{ $r['duration']->format('%i phút %s giây') }}.@endif</p>
            </div>
            <div class="tv-card">
                <h3>Mã của khách phổ biến hay hiếm?</h3>
                @if ($r['codeShare'] !== null)
                    <p class="tv-big">{{ $r['codeShare'] }}%</p>
                    <p>khách đã làm bài có mã <b>{{ $r['customerCode'] }}</b> ({{ $r['population'] }} bài làm).</p>
                @else
                    <p class="tv-muted">Cần từ {{ \App\Modules\Respondent\Support\CounselorReport::MIN_POPULATION }} bài làm để so sánh (hiện {{ $r['population'] }}).</p>
                @endif
                <h3 style="margin-top:14px">Các lần làm bài</h3>
                <table class="tv-table">
                    <thead><tr><th>Ngày</th><th>Mã</th>@foreach ($order as $g)<th class="num">{{ $g }}</th>@endforeach</tr></thead>
                    <tbody>
                        @foreach ($r['attemptsList'] as $a)
                            <tr @class(['is-top' => $a['current']])><td>{{ $a['date'] }}</td><td><b>{{ $a['code'] }}</b></td>
                                @foreach ($order as $g)<td class="num">{{ isset($a['means'][$g]) ? $n($a['means'][$g]) : '—' }}</td>@endforeach</tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="tv-card">
            <h3>36 câu khách đã trả lời</h3>
            <div class="tv-scroll">
                <table class="tv-table">
                    <thead><tr><th>#</th><th>Nhóm</th><th>Câu hỏi</th><th>Khách chọn</th><th class="num">Giây</th></tr></thead>
                    <tbody>
                        @foreach ($r['answers'] as $a)
                            <tr><td>{{ $a['order'] }}</td><td>{{ $a['group'] }}</td><td>{{ $a['text'] }}</td><td>{{ $a['value'] ? $a['value'].' – '.$a['label'] : '—' }}</td><td class="num">{{ $a['seconds'] ?? '—' }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </details>

    <section class="tv-card tv-glossary">
        <h3>Thuật ngữ</h3>
        <dl>
            <dt>Mã đầy đủ / mã khách thấy</dt><dd>3 nhóm điểm cao nhất; khách chỉ thấy 2 chữ đầu (trừ khi admin bật chữ thứ 3).</dd>
            <dt>Mã thay thế</dt><dd>Khi hai nhóm sát điểm nhau, thứ tự có thể đảo; mã thay thế là cách đọc khác cũng hợp lý.</dd>
            <dt>Độ nhất quán</dt><dd>Hai nhóm đầu đứng cạnh nhau trên lục giác (cao), cách một (trung bình) hay đối diện (thấp).</dd>
            <dt>Độ rõ nét</dt><dd>Chênh lệch giữa nhóm cao nhất và thấp nhất; càng lớn khách càng biết rõ mình thích gì.</dd>
            <dt>Mức khớp (chỉ số C)</dt><dd>Ngành có mã Holland giống mã khách đến đâu, 0–18; khách không thấy con số này.</dd>
        </dl>
    </section>
</main>
<script>
    document.querySelectorAll('[data-copy]').forEach(function (b) {
        b.addEventListener('click', function () {
            navigator.clipboard && navigator.clipboard.writeText(b.getAttribute('data-copy')).then(function () {
                var t = b.textContent; b.textContent = 'Đã chép'; setTimeout(function () { b.textContent = t; }, 1500);
            });
        });
    });
</script>
</body>
</html>
