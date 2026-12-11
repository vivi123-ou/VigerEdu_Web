{{--
    Trang bìa báo cáo khách (Vân 03/12/2026, theo kiểu bìa báo cáo tư vấn / SII): logo, dải màu, tiêu đề, mã Holland và ngày làm bài.
    KHÔNG ghi họ tên. Bản in: một trang riêng; trên web: khung tiêu đề gọn. Chữ sửa ở admin "Mẫu báo cáo khách hàng".
--}}
<section class="rp-cover" aria-label="Trang bìa báo cáo">
    <div class="rp-cover__logo">
        <img src="{{ media_url(setting('logo_path', 'img/logo.png')) }}" alt="" width="64" height="64">
        <span>{{ setting('brand_title', setting('site_name', 'VIGER EDU')) }}@if (filled(setting('site_tagline')))<small>{{ setting('site_tagline') }}</small>@endif</span>
    </div>
    <div class="rp-cover__band"></div>
    <h1 class="rp-cover__title">{{ setting('report_cover_title', 'Báo cáo kết quả trắc nghiệm Holland') }}</h1>
    @if (filled(setting('report_cover_subtitle', 'VIGER EDU Career Map, định hướng ngành học tại Đức')))
        <p class="rp-cover__sub">{{ setting('report_cover_subtitle', 'VIGER EDU Career Map, định hướng ngành học tại Đức') }}</p>
    @endif
    <div class="rp-cover__band rp-cover__band--thin"></div>
    <div class="rp-cover__result">
        <span>{{ setting('report_cover_code_label', 'Mã Holland của bạn') }}</span>
        <b>{{ $report['code'] }}</b>
        <span class="rp-cover__names">{{ implode(' và ', $report['names']) }}</span>
        @if ($report['completed_at'])
            <span>Ngày làm bài: {{ $report['completed_at']->timezone(config('app.timezone'))->format('d/m/Y') }}</span>
        @endif
    </div>
    {{-- Trang bìa PDF chỉ in đoạn đầu của chú thích; đủ các đoạn ở cuối báo cáo. --}}
    @if ($coverNote = \App\Modules\Assessment\Support\ReportLayout::noteParagraphs()[0] ?? null)
        <p class="rp-cover__note rp-print-only">{{ $coverNote }}</p>
    @endif
</section>
