{{-- 01 Nhóm sở thích: mã lớn, giải thích 2 nhóm (và chữ thứ 3 khi bật cho khách), lục giác cá nhân, "Khi hai nhóm kết hợp". --}}
@php($hex = $report['hexagon'])
<section class="rp-sec rp-groups">
    @include('public.report.head')
    <div class="rp-groups__grid">
        <div>
            <div class="rp-code">
                <div class="rp-code__letters" aria-label="Mã Holland {{ $report['code'] }}">{{ $report['code'] }}</div>
                <div class="rp-code__names">{{ implode(' và ', $report['names']) }}</div>
            </div>
            @foreach ($report['explain'] as $i => $item)
                <div @class(['rp-trait', 'rp-trait--second' => $i === 1])>
                    <h3>{{ $item['heading'] }}</h3>
                    @if (filled($item['text']))
                        <p>{{ $item['text'] }}</p>
                    @endif
                </div>
            @endforeach
            @if ($report['third'])
                <div class="rp-trait rp-trait--third">
                    <h3>{{ $report['third']['heading'] }}</h3>
                    @if (filled($report['third']['text']))
                        <p>{{ $report['third']['text'] }}</p>
                    @endif
                </div>
            @endif
        </div>
        <figure class="rp-card rp-hex">
            <svg viewBox="-70 -10 440 320" width="100%" role="img" aria-label="Hình lục giác mức độ quan tâm 6 nhóm">
                <polygon points="{{ $hex['outline'] }}" fill="#fff" stroke="#CFD6DE"/>
                <polygon points="{{ $hex['mid'] }}" fill="none" stroke="#E3E7EC" stroke-dasharray="3 4"/>
                <g stroke="#EEF1F4">
                    @foreach ($hex['axes'] as [$x, $y])
                        <line x1="150" y1="150" x2="{{ $x }}" y2="{{ $y }}"/>
                    @endforeach
                </g>
                <polygon points="{{ $hex['polygon'] }}" fill="rgba(193,18,31,.12)" stroke="#C1121F" stroke-width="2" stroke-linejoin="round"/>
                @foreach ($hex['dots'] as [$x, $y])
                    <circle cx="{{ $x }}" cy="{{ $y }}" r="5" fill="#C1121F"/>
                @endforeach
                @foreach ($hex['labels'] as $i => [$text, $x, $y, $anchor])
                    @php($code = str_split(\App\Modules\Assessment\Services\ScoringEngine::ORDER)[$i])
                    <text x="{{ $x }}" y="{{ $y }}" text-anchor="{{ $anchor }}" class="rp-hex__label" fill="{{ \App\Modules\Assessment\Support\ReportLayout::GROUPS[$code][2] }}">{{ $code }}</text>
                @endforeach
            </svg>
            <figcaption>{{ setting('report_hex_caption', 'Vùng tô đỏ thể hiện mức độ quan tâm của bạn ở 6 nhóm') }}</figcaption>
        </figure>
    </div>
    @if (filled($report['combine']))
        <div class="rp-combo">
            <h4>{{ setting('report_combine_heading', 'Khi hai nhóm kết hợp') }}</h4>
            <p>{{ $report['combine'] }}</p>
        </div>
    @endif
</section>
