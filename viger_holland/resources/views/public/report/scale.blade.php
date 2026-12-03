{{-- 02 Mức độ quan tâm 6 nhóm: thanh ngang + nhãn chữ. Không điểm số, không %. --}}
<section class="rp-sec">
    @include('public.report.head')
    <div class="rp-scale">
        @foreach ($report['scale'] as $row)
            <div @class(['rp-scale__row', 'is-top' => $row['top']])>
                <div class="rp-scale__name"><span class="rp-badge" style="background:{{ $row['color'] }}">{{ $row['code'] }}</span>{{ $row['name'] }}</div>
                <div class="rp-scale__bar"><i style="width:{{ $row['width'] }}%"></i></div>
                <div class="rp-scale__level">{{ $row['band'] }}</div>
            </div>
        @endforeach
    </div>
</section>
