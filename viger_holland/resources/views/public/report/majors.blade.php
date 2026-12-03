{{-- 03 Ngành học tại Đức: tên Việt / Đức, hệ đào tạo, nhãn chữ (không %), lý do, nghề tham khảo. --}}
@if ($report['majors'])
    <section class="rp-sec">
        @include('public.report.head')
        <div class="rp-majors">
            @foreach ($report['majors'] as $major)
                <div @class(['rp-major', 'rp-major--main' => $major['level'] === 1])>
                    <div class="rp-major__top">
                        <div>
                            <h3>{{ $major['name_vi'] }}</h3>
                            @if (filled($major['name_de']) || filled($major['routes']))
                                <span class="rp-major__de">{{ collect([$major['name_de'], $major['routes']])->filter()->implode(' · ') }}</span>
                            @endif
                        </div>
                        <span class="rp-pill rp-pill--{{ $major['level'] }}">{{ $major['label'] }}</span>
                    </div>
                    <p class="rp-major__why"><span>{{ setting('report_why_label', 'Vì sao được đề xuất') }}:</span> {{ $major['why'] }}</p>
                    @if ($major['occupations'])
                        <p class="rp-major__jobs"><span>{{ setting('report_jobs_label', 'Nghề tham khảo') }}:</span> {{ implode(', ', $major['occupations']) }}</p>
                    @endif
                </div>
            @endforeach
        </div>
    </section>
@endif
