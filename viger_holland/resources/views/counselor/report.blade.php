{{--
    Báo cáo tư vấn Holland – khuôn mẫu theo "Strong Interest Inventory Profile" (Vân chọn 03/12/2026), chỉnh cho bối cảnh VIGER EDU:
    Bìa (báo cáo chuẩn bị cho + hồ sơ học sinh) → Tóm tắt hồ sơ → Phần 1: 6 nhóm sở thích → Phần 2: Ngành học tại Đức →
    Phần 3: Chuẩn bị buổi tư vấn → Phần 4: Tóm tắt câu trả lời (+ 36 câu, thuật ngữ).
    Trên màn hình là các trang A4 nối nhau; In / Lưu PDF ra đúng từng trang. SĐT, email chỉ hiện khi đã đăng nhập Holland ($showContacts).
    Biến: $r (CounselorReport::make), $showContacts.
--}}
@php
    use App\Modules\Respondent\Support\InternalReport;
    $n = fn ($v) => InternalReport::number((float) $v);
    $c = $r['customer'];
    $name = mb_strtoupper($c['name']);
    $date = $r['session']->verified_at?->format('d/m/Y');
    $page = 0;
    $head = function () use (&$page, $name, $r) { return '<div class="pg-head"><span>Báo cáo tư vấn Holland · VIGER EDU</span><span><b>'.e($name).'</b> | '.e($r['reportCode']).' | Trang '.(++$page).'</span></div>'; };
    $zones = ['fit' => ['Hợp', 'Nên tư vấn trước'], 'mid' => ['Có thể', 'Cân nhắc thêm'], 'low' => ['Ít hợp', 'Chỉ nên nhắc nếu khách hỏi']];
    $copy = $r['headline']."\n".collect($r['ask'])->map(fn ($a) => '- '.$a)->implode("\n");
    $tone = ['ok' => 'Tốt', 'warn' => 'Cần lưu ý', 'bad' => 'Cẩn thận', 'muted' => '—'];
@endphp
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Báo cáo tư vấn – {{ $c['name'] }} – {{ $r['reportCode'] }}</title>
    @include('partials.fonts')
    <link rel="stylesheet" href="{{ asset('css/tu-van.css') }}">
</head>
<body>
<div class="toolbar">
    <span>Báo cáo tư vấn · chỉ đọc</span>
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
    <p class="cover-sub">VIGER EDU Career Map · Định hướng ngành học tại Đức</p>
    <div class="cover-band cover-band--thin"></div>
    <div class="cover-for">
        <span>Báo cáo chuẩn bị cho</span>
        <b>{{ $name }}</b>
        <span>Làm bài ngày {{ $date }} · Lần thứ {{ $r['attempt'] }} / {{ $r['attemptCount'] }} · Mã báo cáo {{ $r['reportCode'] }}</span>
    </div>
    <table class="profile">
        <caption>Hồ sơ học sinh</caption>
        <tr><th>Họ tên</th><td>{{ $c['name'] }}</td><th>Ngày sinh</th><td>{{ $c['birth'] ?? '—' }}@if ($c['age']) ({{ $c['age'] }} tuổi)@endif</td></tr>
        <tr><th>Người điền</th><td>{{ $c['role'] ?? '—' }}</td><th>Nguồn</th><td>{{ $c['source'] ?? 'Trực tiếp' }}</td></tr>
        @foreach (array_chunk($c['extra'], 2, true) as $pair)
            <tr>@foreach ($pair as $label => $value)<th>{{ $label }}</th><td>{{ $value }}</td>@endforeach @if (count($pair) === 1)<th></th><td></td>@endif</tr>
        @endforeach
        @if ($showContacts)
            <tr><th>ĐT / Zalo phụ huynh</th><td>{{ $c['parentPhone'] ?? '—' }}</td><th>ĐT học sinh</th><td>{{ $c['phone'] ?? '—' }}</td></tr>
            <tr><th>Email</th><td colspan="3">{{ $c['email'] ?? '—' }}</td></tr>
        @else
            <tr><th>Liên lạc</th><td colspan="3" class="muted">Xem số điện thoại, email trong hồ sơ khách ở CRM.</td></tr>
        @endif
    </table>
    <div class="note-pro"><b>Lưu ý cho tư vấn viên:</b> xem ô "Kiểm tra trước khi tư vấn" ở trang Tóm tắt và Phần 4 (Tóm tắt câu trả lời) trước khi giải thích kết quả. Holland đo <b>sở thích</b>, không đo năng lực.</div>
</section>

{{-- TÓM TẮT HỒ SƠ --}}
<section class="pg">
    {!! $head() !!}
    <h2 class="sec">Tóm tắt hồ sơ <span>Đọc trang này là đủ để tư vấn</span></h2>
    <div class="box box--key">
        <div><small>Nhóm nổi bật nhất</small><b>{{ collect($r['scoresDetailed'])->take(3)->pluck('name')->implode(', ') }}</b></div>
        <div class="box__code"><small>Mã Holland</small><b>{{ $r['code3'] }}</b><em>khách thấy {{ $r['customerCode'] }}@if ($r['alternates']) · mã thay thế {{ implode(', ', $r['alternates']) }}@endif</em></div>
    </div>
    <p class="lead">{{ $r['headline'] }}</p>

    <div class="cols">
        <div>
            <div class="box">
                <h3>5 ngành nên tư vấn trước</h3>
                <ol class="list">
                    @foreach (collect($r['majorsZoned'])->take(5) as $m)
                        <li><b>{{ $m['name_vi'] }}</b> <span class="muted">({{ $m['name_de'] ?? '' }}{{ $m['code'] ? ' · '.$m['code'] : '' }})</span></li>
                    @endforeach
                </ol>
            </div>
            <div class="box box--check">
                <h3>Kiểm tra trước khi tư vấn</h3>
                <ul class="checks">
                    @foreach ($r['lights'] as $l)
                        <li class="t-{{ $l['tone'] }}"><span>{{ $l['title'] }}</span><b>{{ $l['value'] }}</b><em>{{ $l['text'] }}</em></li>
                    @endforeach
                </ul>
            </div>
        </div>
        <div>
            <div class="side">
                <h3>Nhóm ít quan tâm</h3>
                <p>{{ implode(', ', $r['lowGroups']) }}</p>
                <h3>Ngành ít hợp</h3>
                @if ($r['dissimilar'])
                    <ul class="plain">@foreach ($r['dissimilar'] as $d)<li>{{ $d['name'] }} <span class="muted">({{ $d['code'] }})</span></li>@endforeach</ul>
                @else <p class="muted">—</p> @endif
                <h3>Điểm cần hỏi thêm</h3>
                @if ($r['ask'])<ul class="plain">@foreach ($r['ask'] as $a)<li>{{ $a }}</li>@endforeach</ul>@else<p class="muted">Không có điểm bất thường.</p>@endif
            </div>
        </div>
    </div>
</section>

{{-- PHẦN 1 --}}
<section class="pg">
    {!! $head() !!}
    <h2 class="sec">6 nhóm sở thích nghề nghiệp <span>Phần 1</span></h2>
    <p class="intro">Holland chia sở thích nghề nghiệp thành 6 nhóm. Điểm của mỗi nhóm là trung bình các câu học sinh chấm (1–5 sao). Bảng dưới giúp giải thích cho học sinh và phụ huynh mỗi nhóm thích gì, hay làm gì, mạnh kỹ năng nào, coi trọng điều gì.</p>
    <table class="themes">
        <thead><tr><th>Nhóm</th><th>Mã</th><th>Sở thích</th><th>Hoạt động</th><th>Kỹ năng tiềm năng</th><th>Giá trị</th></tr></thead>
        <tbody>
            @foreach ($r['themes'] as $t)
                <tr><td class="t-name" style="color:{{ $t['color'] }}">{{ $t['name'] }}</td><td class="t-code" style="color:{{ $t['color'] }}">{{ $t['code'] }}</td>
                    <td>{{ $t['interests'] }}</td><td>{{ $t['activities'] }}</td><td>{{ $t['skills'] }}</td><td>{{ $t['values'] }}</td></tr>
            @endforeach
        </tbody>
    </table>

    <div class="box box--key box--slim">
        <div><small>Nhóm nổi bật</small><b>{{ collect($r['scoresDetailed'])->take(3)->pluck('name')->implode(', ') }}</b></div>
        <div class="box__code"><small>Mã Holland</small><b>{{ $r['code3'] }}</b></div>
    </div>

    <table class="bars">
        <thead><tr><th>Nhóm</th><th>Mã</th><th class="scale"><div class="ticks"><span>1</span><span>2</span><span>3</span><span>4</span><span>5</span></div><small>Điểm trung bình &amp; mức quan tâm</small></th><th class="num">Điểm</th><th class="num">Lần trước</th><th>So với khách khác</th></tr></thead>
        <tbody>
            @foreach ($r['scoresDetailed'] as $s)
                <tr>
                    <td style="color:{{ $s['color'] }}" class="t-name">{{ $s['name'] }}</td>
                    <td style="color:{{ $s['color'] }}" class="t-code">{{ $s['code'] }}</td>
                    <td class="scale"><div class="bar"><i style="width:{{ max(0, ($s['mean'] - 1) / 4 * 100) }}%;background:{{ $s['color'] }}"><span>{{ mb_strtoupper($s['band']) }}</span></i></div></td>
                    <td class="num"><b>{{ $n($s['mean']) }}</b></td>
                    <td class="num muted">{{ $s['previous'] !== null ? $n($s['previous']) : '—' }}</td>
                    <td class="small">{{ $s['percentile'] !== null ? 'Cao hơn '.$s['percentile'].'%' : 'Chưa đủ dữ liệu' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <p class="intro">Cách đọc: thanh càng dài, học sinh càng thích nhóm đó. Hãy hỏi học sinh: mô tả của 2–3 nhóm đầu có đúng với em không? @if ($r['previous'])Lần làm trước: {{ $r['previous']['date']?->format('d/m/Y') }}, mã {{ $r['previous']['code3'] }}.@endif</p>
</section>

{{-- PHẦN 2 --}}
<section class="pg">
    {!! $head() !!}
    <h2 class="sec">Ngành học tại Đức <span>Phần 2</span></h2>
    <div class="cols cols--wide">
        <div>
            <table class="majors">
                <thead><tr><th>Mã</th><th>Ngành (Việt · Đức)</th><th class="scale"><div class="zones"><span>Ít hợp</span><span>Có thể</span><span>Hợp</span></div></th><th class="num">Mức khớp</th></tr></thead>
                <tbody>
                    @foreach (collect($r['majorsZoned'])->take(12) as $m)
                        <tr @class(['hidden-for-customer' => ! $m['shown']])>
                            <td class="small">{{ $m['code'] ?? '—' }}</td>
                            <td><b>{{ $m['name_vi'] }}</b> <span class="muted small">{{ $m['name_de'] }}</span>
                                @if ($m['pair'])<span class="tag">Ngành nền của cặp mã</span>@endif
                                @if ($m['schools_total'])<div class="small muted">Trường: {{ implode(', ', array_slice($m['schools'], 0, 3)) }}@if ($m['schools_total'] > 3) +{{ $m['schools_total'] - 3 }}@endif</div>@endif
                            </td>
                            <td class="scale"><div class="bar bar--zones"><i class="z-{{ $m['zone'] }}" style="width:{{ $m['c'] !== null ? max(3, $m['c'] / 18 * 100) : 50 }}%"></i></div></td>
                            <td class="num"><b>{{ $m['c'] ?? '—' }}</b></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <p class="small muted" style="margin-top:6px">Tên in đậm: khách thấy trong báo cáo; tên xám: chỉ tư vấn viên thấy.@if (count($r['majorsZoned']) > 12) Còn {{ count($r['majorsZoned']) - 12 }} ngành có mức khớp thấp hơn (xem ở báo cáo nội bộ).@endif</p>
        </div>
        <aside class="side">
            @foreach ($zones as $key => [$label, $hint])
                <h3>{{ $label }} <span class="muted small">({{ $key === 'fit' ? '11 trở lên' : ($key === 'mid' ? '7–10' : 'dưới 7') }})</span></h3>
                <p>{{ $hint }}.</p>
            @endforeach
            <p class="small muted" style="margin-top:12px">Mức khớp (0–18) so mã Holland của ngành với mã của học sinh. "Ngành nền của cặp mã" là ngành chuyên gia chọn sẵn cho 2 chữ đầu, luôn được gợi ý cho khách dù mức khớp thấp. Khách chỉ thấy nhãn chữ, không thấy con số.</p>
        </aside>
    </div>
</section>

{{-- PHẦN 3 --}}
<section class="pg">
    {!! $head() !!}
    <h2 class="sec">Chuẩn bị buổi tư vấn <span>Phần 3</span></h2>
    <div class="box">
        <h3>Gợi ý câu mở đầu cuộc gọi</h3>
        <p class="script">“{{ $r['openingScript'] }}”</p>
    </div>
    <div class="cols">
        <div class="box">
            <h3>Câu nên hỏi</h3>
            <ol class="list">
                @forelse ($r['ask'] as $a)<li>{{ $a }}</li>@empty<li>Em thích hoạt động nào nhất trong tuần? Vì sao?</li>@endforelse
                <li>Em thích học bằng thực hành, làm thật (Ausbildung, Duales Studium) hay học lý thuyết, nghiên cứu (Studium)?</li>
                <li>Học lực, ngoại ngữ (tiếng Đức / Anh) hiện tại của em thế nào?</li>
                <li>Gia đình dự kiến thời gian và chi phí cho việc du học ra sao?</li>
            </ol>
        </div>
        <div class="box">
            <h3>Không nên gợi ý</h3>
            <p>{{ $r['avoid'] ? 'Ngành thiên hẳn về nhóm '.implode(', ', $r['avoid']).' (học sinh ít quan tâm).' : 'Không có nhóm nào dưới mức trung bình.' }}</p>
            <h3 style="margin-top:12px">Ngành ít hợp</h3>
            <p>{{ collect($r['dissimilar'])->pluck('name')->implode(', ') ?: '—' }}</p>
        </div>
    </div>
    <div class="box box--notes">
        <h3>Ghi chú buổi tư vấn</h3>
        @foreach (['Nguyện vọng của học sinh', 'Ý kiến phụ huynh', 'Học lực, ngoại ngữ', 'Ngân sách, thời gian', 'Bước tiếp theo, lịch hẹn'] as $line)
            <div class="note-line"><span>{{ $line }}</span></div>
        @endforeach
    </div>
</section>

{{-- PHẦN 4 --}}
<section class="pg">
    {!! $head() !!}
    <h2 class="sec">Tóm tắt câu trả lời <span>Phần 4</span></h2>
    <p class="intro">Phần này dành cho tư vấn viên kiểm tra chất lượng bài làm trước khi giải thích kết quả.</p>
    <table class="resp">
        <thead><tr><th>Nhóm</th><th class="num">5 sao</th><th class="num">4 sao</th><th class="num">3 sao</th><th class="num">2 sao</th><th class="num">1 sao</th></tr></thead>
        <tbody>
            @foreach ($r['responseSummary'] as $row)
                <tr><td>{{ $row['code'] }} · {{ $r['themes'][array_search($row['code'], array_column($r['themes'], 'code'))]['name'] }}</td>@foreach ($row['pct'] as $p)<td class="num">{{ $p }}%</td>@endforeach</tr>
            @endforeach
            <tr class="total"><td>Tổng</td>@foreach ($r['distributionPct'] as $p)<td class="num">{{ $p }}%</td>@endforeach</tr>
        </tbody>
    </table>
    <p class="small muted">Số câu: {{ array_sum($r['distribution']) }} / {{ count($r['answers']) }} · @if ($r['duration'])Thời gian làm bài: {{ $r['duration']->format('%i phút %s giây') }} · @endif Độ tin cậy: {{ $r['reliability'] }}@if ($r['flags']) ({{ collect($r['flags'])->pluck('label')->implode('; ') }})@endif.</p>

    <h3 class="sub">Thời gian từng trang</h3>
    <table class="resp">
        <thead><tr>@foreach ($r['pages'] as $p)<th class="num">Trang {{ $p['page'] }}</th>@endforeach</tr></thead>
        <tbody><tr>@foreach ($r['pages'] as $p)<td class="num @if ($p['avg'] < 2) warn @endif">{{ $n($p['seconds']) }} giây</td>@endforeach</tr></tbody>
    </table>
    <p class="small muted">Ô tô vàng: trung bình dưới 2 giây / câu, có thể đã đọc lướt.</p>

    @if (count($r['attemptsList']) > 1)
        <h3 class="sub">Các lần làm bài</h3>
        <table class="resp">
            <thead><tr><th>Ngày</th><th>Mã</th>@foreach (str_split('RIASEC') as $g)<th class="num">{{ $g }}</th>@endforeach</tr></thead>
            <tbody>@foreach ($r['attemptsList'] as $a)<tr @class(['total' => $a['current']])><td>{{ $a['date'] }}</td><td>{{ $a['code'] }}</td>@foreach (str_split('RIASEC') as $g)<td class="num">{{ isset($a['means'][$g]) ? $n($a['means'][$g]) : '—' }}</td>@endforeach</tr>@endforeach</tbody>
        </table>
    @endif

    <h3 class="sub">36 câu học sinh đã trả lời</h3>
    <table class="resp resp--q">
        <thead><tr><th>#</th><th>Nhóm</th><th>Câu hỏi</th><th>Chọn</th><th class="num">Giây</th></tr></thead>
        <tbody>@foreach ($r['answers'] as $a)<tr><td>{{ $a['order'] }}</td><td>{{ $a['group'] }}</td><td>{{ $a['text'] }}</td><td>{{ $a['value'] ? $a['value'].' sao' : '—' }}</td><td class="num">{{ $a['seconds'] ?? '—' }}</td></tr>@endforeach</tbody>
    </table>

    <h3 class="sub">Thuật ngữ</h3>
    <dl class="gloss">
        <dt>Mã Holland</dt><dd>3 nhóm điểm cao nhất; học sinh chỉ thấy 2 chữ đầu (trừ khi admin bật chữ thứ 3).</dd>
        <dt>Mã thay thế</dt><dd>Khi hai nhóm sát điểm, thứ tự có thể đảo; mã thay thế cũng là cách đọc hợp lý.</dd>
        <dt>Độ nhất quán</dt><dd>Hai nhóm đầu đứng cạnh nhau trên lục giác (cao), cách một (trung bình) hay đối diện (thấp).</dd>
        <dt>Độ rõ nét</dt><dd>Chênh lệch giữa nhóm cao nhất và thấp nhất; càng lớn, học sinh càng biết rõ mình thích gì.</dd>
        <dt>Mức khớp</dt><dd>Ngành có mã Holland giống mã của học sinh đến đâu (0–18).</dd>
    </dl>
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
