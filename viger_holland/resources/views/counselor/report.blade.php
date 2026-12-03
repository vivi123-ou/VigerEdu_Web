{{--
    Báo cáo tư vấn Holland, khuôn mẫu theo "Strong Interest Inventory Profile" (Vân chọn 03/12/2026), chỉnh cho VIGER EDU.
    Thứ tự: Bìa (hồ sơ học sinh) → Tóm tắt hồ sơ → Phần 1: 6 nhóm sở thích → Phần 2: Ngành học tại Đức →
    Phần 3: Chuẩn bị buổi tư vấn → Phần 4: Tóm tắt câu trả lời → Trang cuối: Ghi chú buổi tư vấn (in ra để ghi tay).
    Vân góp ý 03/12: font Times New Roman, không dùng dấu chấm giữa, màu rõ, ít thông tin rối; tên cột theo nghĩa mức trả lời.
    SĐT, email chỉ hiện khi đã đăng nhập Holland ($showContacts). Biến: $r (CounselorReport::make), $showContacts.
--}}
@php
    use App\Modules\Respondent\Support\InternalReport;
    $n = fn ($v) => InternalReport::number((float) $v);
    $c = $r['customer'];
    $name = mb_strtoupper($c['name']);
    $date = $r['session']->verified_at?->format('d/m/Y');
    $page = 0;
    $head = function () use (&$page, $name, $r) {
        return '<div class="pg-head"><span>Báo cáo tư vấn Holland, VIGER EDU</span><span><b>'.e($name).'</b> | '.e($r['reportCode']).' | Trang '.(++$page).'</span></div>';
    };
    $zones = ['fit' => ['Hợp', 'nên tư vấn trước'], 'mid' => ['Có thể', 'cân nhắc thêm'], 'low' => ['Ít hợp', 'chỉ nhắc nếu học sinh hỏi']];
    $copy = $r['headline']."\n".collect($r['ask'])->map(fn ($a) => '- '.$a)->implode("\n");
    $hasPrevious = $r['previous'] !== null;
    $hasPercentile = collect($r['scoresDetailed'])->contains(fn ($s) => $s['percentile'] !== null);
    $themeName = collect($r['themes'])->pluck('name', 'code');
@endphp
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Báo cáo tư vấn {{ $c['name'] }} ({{ $r['reportCode'] }})</title>
    {{-- Font gần với báo cáo SII (Vân 03/12): Roboto Condensed thay Univers Condensed (tiêu đề, bảng), Source Serif 4 thay Minion (đoạn văn). --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto+Condensed:wght@400;600;700&family=Source+Serif+4:ital,wght@0,400;0,600;1,400&display=swap">
    <link rel="stylesheet" href="{{ asset('css/tu-van.css') }}">
</head>
<body>
<div class="toolbar">
    <span>Báo cáo tư vấn (chỉ đọc)</span>
    <span>
        <button type="button" data-copy="{{ $copy }}">Sao chép tóm tắt</button>
        <button type="button" onclick="window.print()">In / Lưu PDF</button>
    </span>
</div>

{{-- BÌA --}}
<section class="pg pg--cover">
    <div class="cover-logo"><img src="{{ media_url(setting('logo_path', 'img/logo.png')) }}" alt="" width="70" height="70"><span>{{ setting('brand_title', 'VIGER EDU') }}<small>{{ setting('site_tagline') }}</small></span></div>
    <div class="cover-band"></div>
    <h1 class="cover-title">Báo cáo kết quả trắc nghiệm Holland<br>Bản dành cho tư vấn viên</h1>
    <p class="cover-sub">VIGER EDU Career Map, định hướng ngành học tại Đức</p>
    <div class="cover-band cover-band--thin"></div>
    <div class="cover-for">
        <span>Báo cáo chuẩn bị cho</span>
        <b>{{ $name }}</b>
        <span>Ngày làm bài: {{ $date }}</span>
        <span>Lần làm thứ {{ $r['attempt'] }} trên {{ $r['attemptCount'] }}, mã báo cáo {{ $r['reportCode'] }}</span>
    </div>
    <table class="profile">
        <caption>Hồ sơ học sinh</caption>
        <tr><th>Họ tên</th><td>{{ $c['name'] }}</td><th>Ngày sinh</th><td>{{ $c['birth'] ?? '–' }}@if ($c['age']) ({{ $c['age'] }} tuổi)@endif</td></tr>
        <tr><th>Người điền</th><td>{{ $c['role'] ?? '–' }}</td><th>Nguồn</th><td>{{ $c['source'] ?? 'Trực tiếp' }}</td></tr>
        @foreach (array_chunk($c['extra'], 2, true) as $pair)
            <tr>@foreach ($pair as $label => $value)<th>{{ $label }}</th><td>{{ $value }}</td>@endforeach @if (count($pair) === 1)<th></th><td></td>@endif</tr>
        @endforeach
        @if ($showContacts)
            <tr><th>ĐT / Zalo phụ huynh</th><td>{{ $c['parentPhone'] ?? '–' }}</td><th>ĐT học sinh</th><td>{{ $c['phone'] ?? '–' }}</td></tr>
            <tr><th>Email</th><td colspan="3">{{ $c['email'] ?? '–' }}</td></tr>
        @else
            <tr><th>Liên lạc</th><td colspan="3" class="muted">Xem số điện thoại, email trong hồ sơ khách ở CRM.</td></tr>
        @endif
    </table>
    <div class="note-pro"><b>Lưu ý cho tư vấn viên:</b> đọc trang Tóm tắt hồ sơ và Phần 5 (Tóm tắt câu trả lời) trước khi giải thích kết quả. Holland đo <b>sở thích</b>, không đo năng lực. Trang cuối để trống cho ghi chú khi tư vấn.</div>
</section>

{{-- BÁO CÁO NÀY GIÚP GÌ (theo trang 2 của SII) --}}
<section class="pg">
    {!! $head() !!}
    <h2 class="sec">Báo cáo này giúp gì cho buổi tư vấn</h2>
    <p class="intro">Trắc nghiệm Holland giúp tư vấn viên hiểu học sinh thích những hoạt động nào, từ đó gợi ý ngành học tại Đức phù hợp. Kết quả đo <b>sở thích</b>, không đo năng lực hay khả năng trúng tuyển, nên cần kết hợp với học lực, ngoại ngữ, nguyện vọng của học sinh và điều kiện gia đình.</p>
    <div class="cols cols--even">
        <div class="panel">
            <h3>Báo cáo giúp tư vấn viên</h3>
            <ul class="plain">
                <li>Nắm nhanh học sinh thích nhóm hoạt động nào</li>
                <li>Giải thích kết quả cho học sinh và phụ huynh bằng lời dễ hiểu</li>
                <li>Chọn 3 đến 5 ngành nên tư vấn trước, kèm trường có ngành</li>
                <li>Biết điểm nào cần hỏi thêm, nhóm nào không nên gợi ý</li>
                <li>Kiểm tra học sinh có làm bài nghiêm túc không</li>
                <li>Ghi lại kết quả buổi tư vấn ngay trên bản in</li>
            </ul>
        </div>
        <div class="panel">
            <h3>Cách sắp xếp báo cáo</h3>
            <dl class="toc">
                <dt>Tóm tắt hồ sơ</dt><dd>Mã Holland, 5 ngành nên tư vấn, kết quả kiểm tra bài làm, điểm cần hỏi.</dd>
                <dt>Phần 1. Sáu nhóm sở thích</dt><dd>Điểm từng nhóm và lời giải thích mỗi nhóm.</dd>
                <dt>Phần 2. Lĩnh vực hứng thú cụ thể</dt><dd>Lĩnh vực nhỏ trong mỗi nhóm học sinh thích hoặc ít thích.</dd>
                <dt>Phần 3. Ngành học tại Đức</dt><dd>Ngành xếp theo mức khớp: hợp, có thể, ít hợp.</dd>
                <dt>Phần 4. Chuẩn bị buổi tư vấn</dt><dd>Câu mở đầu cuộc gọi, câu nên hỏi.</dd>
                <dt>Phần 5. Tóm tắt câu trả lời</dt><dd>Học sinh chọn mỗi mức bao nhiêu, 36 câu đã trả lời.</dd>
                <dt>Ghi chú buổi tư vấn</dt><dd>Trang trống để ghi tay khi in ra.</dd>
            </dl>
        </div>
    </div>
    <div class="note-pro note-pro--dashed"><i>Lưu ý cho tư vấn viên: xem Phần 5 (Tóm tắt câu trả lời) trước khi giải thích kết quả cho học sinh.</i></div>
</section>

{{-- TÓM TẮT HỒ SƠ --}}
<section class="pg">
    {!! $head() !!}
    <h2 class="sec">Tóm tắt hồ sơ</h2>
    <div class="keybox">
        <div><small>Nhóm nổi bật nhất</small><b>{{ collect($r['scoresDetailed'])->take(3)->pluck('name')->implode(', ') }}</b></div>
        <div class="keybox__code"><small>Mã Holland</small><b>{{ $r['code3'] }}</b><em>Học sinh thấy mã {{ $r['customerCode'] }}</em></div>
    </div>
    <p class="lead">{{ $r['headline'] }}</p>

    <div class="cols">
        <div>
            <h3 class="h3">5 ngành nên tư vấn trước</h3>
            <ol class="list">
                @foreach (collect($r['majorsZoned'])->take(5) as $m)
                    <li><b>{{ $m['name_vi'] }}</b>@if ($m['name_de']) <span class="muted">({{ $m['name_de'] }})</span>@endif</li>
                @endforeach
            </ol>

            <h3 class="h3">Kiểm tra trước khi tư vấn</h3>
            <table class="checks">
                @foreach ($r['lights'] as $l)
                    <tr><th>{{ $l['title'] }}</th><td><span class="pill pill--{{ $l['tone'] }}">{{ $l['value'] }}</span></td></tr>
                    <tr class="checks__why"><td colspan="2">{{ $l['text'] }}</td></tr>
                @endforeach
            </table>
        </div>
        <div>
            <h3 class="h3">Điểm cần hỏi thêm</h3>
            @if ($r['ask'])<ul class="plain">@foreach ($r['ask'] as $a)<li>{{ $a }}</li>@endforeach</ul>@else<p>Không có điểm bất thường.</p>@endif
            <h3 class="h3">Nhóm học sinh ít quan tâm</h3>
            <p>{{ implode(', ', $r['lowGroups']) }}</p>
            @if ($r['dissimilar'])
                <h3 class="h3">Ngành ít hợp</h3>
                <p>{{ collect($r['dissimilar'])->pluck('name')->implode(', ') }}</p>
            @endif
            @if ($r['alternates'])
                <h3 class="h3">Mã thay thế</h3>
                <p>{{ implode(', ', $r['alternates']) }} (các nhóm đầu sát điểm nhau)</p>
            @endif
        </div>
    </div>
</section>

{{-- PHẦN 1 (theo trang General Occupational Themes của SII) --}}
<section class="pg">
    {!! $head() !!}
    <h2 class="sec">Phần 1. Sáu nhóm sở thích nghề nghiệp</h2>
    <p class="intro">Holland chia sở thích nghề nghiệp thành 6 nhóm. Mỗi nhóm gắn với những sở thích, hoạt động, kỹ năng và giá trị riêng. Điểm của mỗi nhóm là trung bình các câu học sinh tự chấm, từ 1 (hoàn toàn không giống tôi) đến 5 (hoàn toàn giống tôi).</p>
    <h3 class="cap">Mô tả 6 nhóm</h3>
    <table class="sii">
        <thead><tr><th>Nhóm</th><th class="c">Mã</th><th>Sở thích</th><th>Hoạt động</th><th>Kỹ năng tiềm năng</th><th>Giá trị</th></tr></thead>
        <tbody>
            @foreach ($r['themes'] as $t)
                <tr><td class="sii-name" style="color:{{ $t['color'] }}">{{ $t['name'] }}</td><td class="c sii-code" style="color:{{ $t['color'] }}">{{ $t['code'] }}</td>
                    <td>{{ $t['interests'] }}</td><td>{{ $t['activities'] }}</td><td>{{ $t['skills'] }}</td><td>{{ $t['values'] }}</td></tr>
            @endforeach
        </tbody>
    </table>

    <div class="keybar">
        <div><small>Nhóm nổi bật nhất</small><b>{{ collect($r['scoresDetailed'])->take(3)->pluck('name')->implode(', ') }}</b></div>
        <div><small>Mã Holland</small><b>{{ $r['code3'] }}</b></div>
    </div>

    <table class="sii sii--bars">
        <thead><tr><th>Nhóm</th><th class="c">Mã</th><th class="sii-scale"><div class="sii-ticks"><span>1</span><span>2</span><span>3</span><span>4</span><span>5</span></div>Điểm trung bình và mức quan tâm</th><th class="num">Điểm</th>@if ($hasPrevious)<th class="num">Lần trước</th>@endif</tr></thead>
        <tbody>
            @foreach ($r['scoresDetailed'] as $s)
                <tr>
                    <td class="sii-name" style="color:{{ $s['color'] }}">{{ $s['name'] }}</td>
                    <td class="c sii-code" style="color:{{ $s['color'] }}">{{ $s['code'] }}</td>
                    <td class="sii-scale"><div class="sii-track"><i style="width:{{ max(8, ($s['mean'] - 1) / 4 * 100) }}%;background:{{ $s['color'] }}"><span>{{ mb_strtoupper($s['band']) }}</span></i></div></td>
                    <td class="num sii-score" style="color:{{ $s['color'] }}">{{ $n($s['mean']) }}</td>
                    @if ($hasPrevious)<td class="num muted">{{ $s['previous'] !== null ? $n($s['previous']) : '–' }}</td>@endif
                </tr>
            @endforeach
        </tbody>
    </table>
    <p class="intro" style="margin-top:12px">Biểu đồ xếp các nhóm từ học sinh thích nhất đến ít thích nhất. Đọc mô tả của 2 đến 3 nhóm đầu cùng học sinh và hỏi: mô tả này có đúng với em không?@if ($hasPercentile) So với các học sinh khác: {{ collect($r['scoresDetailed'])->take(2)->map(fn ($s) => $s['name'].' cao hơn '.$s['percentile'].'%')->implode(', ') }}.@endif</p>
</section>

{{-- PHẦN 2 (theo trang Basic Interest Scales của SII): lĩnh vực hứng thú cụ thể = chủ đề của 36 câu --}}
@php
    $short = ['Rất quan tâm' => 'RẤT CAO', 'Quan tâm' => 'CAO', 'Quan tâm trung bình' => 'VỪA', 'Ít quan tâm' => 'THẤP', 'Rất ít quan tâm' => 'RẤT THẤP'];
    $facetGroups = collect($r['facets']['groups'])->filter(fn ($g) => count($g['items']) > 0)->values();
    $half = (int) ceil($facetGroups->count() / 2);
@endphp
<section class="pg">
    {!! $head() !!}
    <h2 class="sec">Phần 2. Lĩnh vực hứng thú cụ thể</h2>
    <p class="intro">Mỗi nhóm gồm nhiều lĩnh vực nhỏ. Điểm dưới đây tính từ các câu học sinh đã trả lời trong từng lĩnh vực, nên chỉ có những lĩnh vực xuất hiện trong bài làm lần này. Mỗi lĩnh vực có 1 đến 2 câu: dùng để gợi ý câu hỏi, không dùng để kết luận.</p>
    <div class="cols cols--top">
        <div class="panel">
            <h3>5 lĩnh vực học sinh thích nhất</h3>
            <ol class="toplist">
                @foreach ($r['facets']['top'] as $f)
                    <li>{{ $f['name'] }} ({{ $f['group'] }})</li>
                @endforeach
            </ol>
        </div>
        <div class="least">
            <h3 class="h3">Lĩnh vực ít hứng thú</h3>
            @foreach ($r['facets']['least'] as $f)
                <p><b>{{ $f['name'] }} ({{ $f['group'] }})</b></p>
            @endforeach
        </div>
    </div>
    <div class="facet-cols">
        @foreach ([$facetGroups->slice(0, $half), $facetGroups->slice($half)] as $column)
            <div>
                @foreach ($column as $g)
                    <h4 class="facet-head" style="color:{{ $g['color'] }}">{{ mb_strtoupper($g['name']) }} <span>({{ $g['band'] }})</span></h4>
                    <table class="sii sii--facet">
                        <thead><tr><th>Lĩnh vực</th><th class="sii-scale"><div class="sii-ticks"><span>1</span><span>2</span><span>3</span><span>4</span><span>5</span></div></th><th class="num">Điểm</th></tr></thead>
                        <tbody>
                            @foreach ($g['items'] as $f)
                                <tr>
                                    <td>{{ $f['name'] }}</td>
                                    <td class="sii-scale"><div class="sii-track"><i style="width:{{ max(10, ($f['mean'] - 1) / 4 * 100) }}%;background:{{ $g['color'] }}"><span>{{ $short[$f['band']] ?? '' }}</span></i></div></td>
                                    <td class="num">{{ $n($f['mean']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endforeach
            </div>
        @endforeach
    </div>
</section>

{{-- PHẦN 3 --}}
<section class="pg">
    {!! $head() !!}
    <h2 class="sec">Phần 3. Ngành học tại Đức</h2>
    <p class="intro">Mức khớp (0 đến 18) cho biết mã Holland của ngành giống mã của học sinh đến đâu. Học sinh chỉ thấy nhãn chữ, không thấy con số.</p>
    <div class="legend">
        @foreach ($zones as $key => [$label, $hint])
            <span><i class="z-{{ $key }}"></i><b>{{ $label }}</b> ({{ $key === 'fit' ? 'từ 11' : ($key === 'mid' ? '7 đến 10' : 'dưới 7') }}): {{ $hint }}</span>
        @endforeach
    </div>
    <table class="sii sii--majors">
        <thead><tr><th>Ngành</th><th>Tên tiếng Đức</th><th class="scale">Mức khớp</th><th class="num">Điểm</th><th>Trường có ngành</th></tr></thead>
        <tbody>
            @foreach (collect($r['majorsZoned'])->take(12) as $m)
                <tr @class(['hidden-for-customer' => ! $m['shown']])>
                    <td><b>{{ $m['name_vi'] }}</b>@if ($m['pair'])<br><span class="tag">Ngành nền của cặp mã</span>@endif</td>
                    <td class="muted">{{ $m['name_de'] ?? '–' }}</td>
                    <td class="scale"><div class="bar bar--thin"><i class="z-{{ $m['zone'] }}" style="width:{{ $m['c'] !== null ? max(3, $m['c'] / 18 * 100) : 50 }}%"></i></div></td>
                    <td class="num"><b>{{ $m['c'] ?? '–' }}</b></td>
                    <td class="small">{{ $m['schools_total'] ? $m['schools_total'].' trường' : '–' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <p class="small muted">Tên in đậm: học sinh thấy trong báo cáo. Tên màu xám: chỉ tư vấn viên thấy. "Ngành nền của cặp mã" là ngành chuyên gia chọn sẵn cho 2 chữ đầu của mã, luôn được gợi ý.@if (count($r['majorsZoned']) > 12) Còn {{ count($r['majorsZoned']) - 12 }} ngành có mức khớp thấp hơn, xem ở báo cáo nội bộ.@endif</p>
    @php($withSchools = collect($r['majorsZoned'])->filter(fn ($m) => $m['shown'] && ! empty($m['schools'])))
    @if ($withSchools->isNotEmpty())
        <h3 class="h3">Trường có ngành gợi ý (tham khảo)</h3>
        <table class="sii sii--schools">
            <tbody>
                @foreach ($withSchools as $m)
                    <tr>
                        <td><b>{{ $m['name_vi'] }}</b></td>
                        <td class="small">{{ implode(', ', $m['schools']) }}@if ($m['schools_total'] > count($m['schools'])), và {{ $m['schools_total'] - count($m['schools']) }} trường khác trong admin @endif</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p class="small muted">Danh sách lấy từ "Trường &amp; vùng" &gt; "Ngành của trường", chỉ để tham khảo khi tư vấn: cần đối chiếu điều kiện đầu vào, ngôn ngữ và học phí trên trang trường trước khi đề xuất cho học sinh.</p>
    @endif
</section>

{{-- PHẦN 4 --}}
<section class="pg">
    {!! $head() !!}
    <h2 class="sec">Phần 4. Chuẩn bị buổi tư vấn</h2>
    <h3 class="h3">Gợi ý câu mở đầu cuộc gọi</h3>
    <p class="script">{{ $r['openingScript'] }}</p>

    <h3 class="h3 h3--space">Câu nên hỏi</h3>
    <ol class="list">
        @foreach ($r['ask'] as $a)<li>{{ $a }}</li>@endforeach
        <li>Em thích hoạt động nào nhất trong tuần? Vì sao?</li>
        <li>Em thích học bằng thực hành, làm thật (Ausbildung, Duales Studium) hay học lý thuyết, nghiên cứu (Studium)?</li>
        <li>Học lực và ngoại ngữ (tiếng Đức, tiếng Anh) hiện tại của em thế nào?</li>
        <li>Gia đình dự kiến thời gian và chi phí cho việc du học ra sao?</li>
    </ol>

    <h3 class="h3 h3--space">Không nên gợi ý</h3>
    <p>{{ $r['avoid'] ? 'Ngành thiên hẳn về nhóm '.implode(', ', $r['avoid']).', vì học sinh ít quan tâm.' : 'Không có nhóm nào dưới mức trung bình.' }}@if ($r['dissimilar']) Ví dụ: {{ collect($r['dissimilar'])->pluck('name')->implode(', ') }}.@endif</p>
</section>

{{-- PHẦN 5 --}}
<section class="pg">
    {!! $head() !!}
    <h2 class="sec">Phần 5. Tóm tắt câu trả lời</h2>
    <p class="intro">Dùng để kiểm tra học sinh có làm bài nghiêm túc không. Mỗi ô là tỉ lệ câu trong nhóm học sinh chọn mức đó.</p>
    <table class="sii sii--resp">
        <thead><tr><th>Nhóm</th>@foreach ($r['likert'] as $i => $label)<th class="num">{{ $label }}<small>{{ 5 - $i }} sao</small></th>@endforeach</tr></thead>
        <tbody>
            @foreach ($r['responseSummary'] as $row)
                <tr><td>{{ $row['code'] }}, {{ $themeName[$row['code']] ?? '' }}</td>@foreach ($row['pct'] as $p)<td class="num">{{ $p }}%</td>@endforeach</tr>
            @endforeach
            <tr class="total"><td>Cả bài</td>@foreach ($r['distributionPct'] as $p)<td class="num">{{ $p }}%</td>@endforeach</tr>
        </tbody>
    </table>
    <table class="checks checks--wide">
        <tr><th>Số câu đã trả lời</th><td>{{ array_sum($r['distribution']) }} trên {{ count($r['answers']) }}</td></tr>
        @if ($r['duration'])<tr><th>Thời gian làm bài</th><td>{{ (int) $r['duration']->format('%i') }} phút {{ (int) $r['duration']->format('%s') }} giây</td></tr>@endif
        <tr><th>Độ tin cậy</th><td><span class="pill pill--{{ $r['lights'][0]['tone'] }}">{{ $r['reliability'] }}</span>@if ($r['flags']) {{ collect($r['flags'])->map(fn ($f) => mb_strtolower($f['label']).' ('.$f['detail'].')')->implode('; ') }}@endif</td></tr>
    </table>

    @if (count($r['attemptsList']) > 1)
        <h3 class="h3 h3--space">Các lần làm bài</h3>
        <table class="sii sii--resp">
            <thead><tr><th>Ngày</th><th>Mã</th>@foreach (str_split('RIASEC') as $g)<th class="num">{{ $g }}</th>@endforeach</tr></thead>
            <tbody>@foreach ($r['attemptsList'] as $a)<tr @class(['total' => $a['current']])><td>{{ $a['date'] }}</td><td>{{ $a['code'] }}</td>@foreach (str_split('RIASEC') as $g)<td class="num">{{ isset($a['means'][$g]) ? $n($a['means'][$g]) : '–' }}</td>@endforeach</tr>@endforeach</tbody>
        </table>
    @endif

    <h3 class="h3 h3--space">36 câu học sinh đã trả lời</h3>
    <table class="sii sii--resp sii--q">
        <thead><tr><th>STT</th><th>Nhóm</th><th>Câu hỏi</th><th>Học sinh chọn</th></tr></thead>
        <tbody>@foreach ($r['answers'] as $a)<tr><td>{{ $a['order'] }}</td><td>{{ $a['group'] }}</td><td>{{ $a['text'] }}</td><td>{{ $a['label'] ?? '–' }}</td></tr>@endforeach</tbody>
    </table>
</section>

{{-- TRANG CUỐI: GHI CHÚ --}}
<section class="pg pg--notes">
    {!! $head() !!}
    <h2 class="sec">Ghi chú buổi tư vấn</h2>
    <p class="intro">Ngày tư vấn: ............................ &nbsp; Tư vấn viên: ..................................................</p>
    @foreach (['Nguyện vọng của học sinh' => 4, 'Ý kiến của phụ huynh' => 3, 'Học lực, ngoại ngữ' => 3, 'Ngân sách, thời gian dự kiến' => 2, 'Ngành, trường đã thống nhất' => 3, 'Bước tiếp theo, lịch hẹn' => 3] as $label => $lines)
        <div class="note-block">
            <h3 class="h3">{{ $label }}</h3>
            @for ($i = 0; $i < $lines; $i++)<div class="note-line"></div>@endfor
        </div>
    @endforeach
</section>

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
