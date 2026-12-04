{{-- Sơ đồ 6 nhóm RIASEC vẽ bằng SVG (không ảnh, không JS): vòng tròn màu + chữ cái (in đen trắng vẫn đọc được), icon, tên, mô tả. --}}
@php($diagram = \App\Modules\Assessment\Support\ReportLayout::diagram())
<svg class="rp-riasec__svg" viewBox="-70 0 740 440" width="100%" role="img" aria-label="Sơ đồ 6 nhóm sở thích nghề nghiệp RIASEC">
    <polygon points="{{ $diagram['outline'] }}" fill="#FBF8F2" stroke="#D8DEE5" stroke-width="1.5"/>
    <text x="300" y="214" text-anchor="middle" class="rp-riasec__center">RIASEC</text>
    <text x="300" y="236" text-anchor="middle" class="rp-riasec__sub">6 nhóm sở thích</text>
    @foreach ($diagram['nodes'] as $node)
        <g transform="translate({{ $node['ix'] }},{{ $node['iy'] }})" fill="none" stroke="{{ $node['color'] }}" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $node['icon'] }}"/></g>
        <circle cx="{{ $node['x'] }}" cy="{{ $node['y'] }}" r="28" fill="{{ $node['color'] }}"/>
        <text x="{{ $node['x'] }}" y="{{ $node['y'] + 9 }}" text-anchor="middle" class="rp-riasec__letter">{{ $node['code'] }}</text>
        <text x="{{ $node['lx'] }}" y="{{ $node['ly'] }}" text-anchor="{{ $node['anchor'] }}" class="rp-riasec__name" fill="{{ $node['color'] }}">{{ $node['name'] }}</text>
        @if (filled($node['desc']))
            <text x="{{ $node['lx'] }}" y="{{ $node['ly'] + 17 }}" text-anchor="{{ $node['anchor'] }}" class="rp-riasec__desc">{{ $node['desc'] }}</text>
        @endif
    @endforeach
</svg>
