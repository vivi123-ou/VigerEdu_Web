{{--
    Thân báo cáo đầy đủ của khách – thiết kế "Hồ sơ học thuật châu Âu" (Vân chọn 03/12/2026, dựng lại từ bản Gemini).
    Các phần (giới thiệu Holland, 01 nhóm sở thích, 02 mức độ, 03 ngành, 04 trường đại học gợi ý, 05 đọc thêm, 06 bước tiếp theo, lưu báo cáo, lưu ý;
    phần không có nội dung cho khách này thì ẩn và không chiếm số)
    hiện theo thứ tự và bật/tắt ở admin "Mẫu báo cáo khách hàng" (App\Modules\Assessment\Support\ReportLayout).
    Tiêu đề "Báo cáo kết quả trắc nghiệm" đứng trước phần đầu tiên không phải phần giới thiệu.
    Dùng ở trang /bao-cao (lần đầu) và khi tải lại (ReportController::view). In ra PDF bằng trình duyệt: public/css/bao-cao.css (@media print).
    Không họ tên, không mã báo cáo, không điểm số, không %.
--}}
@php
    $titleShown = false;
@endphp

<article class="rp" data-report-body>
    @if (($report['previous'] ?? null) && filled(setting('report_duplicate_notice')))
        {{-- Email đã có báo cáo từ lần làm trước (chỉ hiện trên web, không in ra PDF). --}}
        <p class="rp-dup rp-web-only" role="status">{{ strtr((string) setting('report_duplicate_notice'), ['{ngay}' => $report['previous']['date'], '{so_lan}' => (string) $report['previous']['count']]) }}</p>
    @endif
    @include('public.report.cover', ['report' => $report])
    @include('public.report.print-header')

    @foreach (\App\Modules\Assessment\Support\ReportLayout::visibleSections($report) as $section)
        @if (! $titleShown && $section['key'] !== 'intro')
            @include('public.report.title', ['report' => $report])
            @php($titleShown = true)
        @endif
        @include('public.report.'.$section['key'], ['report' => $report, 'section' => $section])
    @endforeach

    @unless ($titleShown)
        @include('public.report.title', ['report' => $report])
    @endunless
</article>
