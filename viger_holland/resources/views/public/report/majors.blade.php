{{-- 03 Ngành học tại Đức: câu "chỉ mang tính tham khảo", tên Việt / Đức, hệ đào tạo, nhãn chữ (không %), lý do, nghề tham khảo kèm công việc điển hình, vài trường tham khảo (đã kiểm tra). --}}
@if ($report['majors'])
    <section class="rp-sec">
        @include('public.report.head')
        @if (filled(setting('report_majors_note')))
            <p class="rp-ref-note">{{ setting('report_majors_note') }}</p>
        @endif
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
                    @if ($major['jobs'] ?? [])
                        <div class="rp-major__jobs">
                            <span>{{ setting('report_jobs_label', 'Nghề tham khảo') }}:</span>
                            <ul class="rp-jobs">
                                @foreach ($major['jobs'] as $job)
                                    <li><b>{{ $job['name'] }}</b>@if ($job['tasks'])<span class="rp-jobs__tasks">: {{ $job['tasks'] }}</span>@endif</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    @if ($major['schools'] ?? [])
                        <p class="rp-major__jobs rp-major__schools"><span>{{ setting('report_schools_label', 'Vài trường tham khảo') }}:</span> {{ implode(', ', $major['schools']) }}</p>
                    @endif
                </div>
            @endforeach
        </div>
    </section>
@endif
