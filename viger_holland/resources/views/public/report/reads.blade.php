{{-- 04 Đọc thêm: bài viết trên web chính do admin gắn link, lọc theo mã của khách. Không có link nào hợp thì ẩn cả phần. --}}
@php($links = \App\Modules\Assessment\Support\ReportLayout::links($report['code']))
@if ($links)
    <section class="rp-sec">
        @include('public.report.head')
        @if (filled(setting('report_reads_intro')))
            <p class="rp-lead">{{ setting('report_reads_intro') }}</p>
        @endif
        <div class="rp-reads">
            @foreach ($links as $link)
                <a class="rp-read" href="{{ $link['url'] }}" target="_blank" rel="noopener" data-track="read_more_clicked">
                    @if (filled($link['tag']))
                        <span class="rp-read__tag">{{ $link['tag'] }}</span>
                    @endif
                    <h3>{{ $link['title'] }}</h3>
                    @if (filled($link['desc']))
                        <p>{{ $link['desc'] }}</p>
                    @endif
                    <span class="rp-read__more">{{ setting('report_reads_more', 'Đọc bài viết →') }}</span>
                    <span class="rp-print-only rp-read__url">{{ preg_replace('#^https?://(www\.)?#', '', $link['url']) }}</span>
                </a>
            @endforeach
        </div>
    </section>
@endif
