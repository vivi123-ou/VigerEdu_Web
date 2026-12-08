{{-- Các trường đại học gợi ý phù hợp (Thầy yêu cầu 08/12/2026): gộp theo trường các ngành gợi ý ở phần ngành;
     chỉ trường đã kiểm tra link, số trường do admin đặt (report_schools_max). Biến: $report['schools'], $section. --}}
@if ($report['schools'] ?? [])
    <section class="rp-sec">
        @include('public.report.head')
        @if (filled(setting('report_schools_note')))
            <p class="rp-ref-note">{{ setting('report_schools_note') }}</p>
        @endif
        <div class="rp-schools">
            @foreach ($report['schools'] as $school)
                <div class="rp-school">
                    <div class="rp-school__top">
                        <h3>{{ $school['name'] }}</h3>
                        @if ($school['city'])
                            <span class="rp-school__city">{{ $school['city'] }}</span>
                        @endif
                    </div>
                    <p class="rp-school__majors"><span>{{ setting('report_schools_majors_label', 'Ngành phù hợp') }}:</span> {{ implode(', ', $school['majors']) }}</p>
                    @if ($school['url'])
                        <a class="rp-school__link" href="{{ $school['url'] }}" target="_blank" rel="noopener nofollow">{{ setting('report_schools_link_label', 'Trang chính thức') }} ↗</a>
                        <span class="rp-print-only rp-school__url">{{ $school['url'] }}</span>
                    @endif
                </div>
            @endforeach
        </div>
    </section>
@endif
