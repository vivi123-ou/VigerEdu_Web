{{--
    Thân báo cáo đầy đủ của khách – thiết kế "Hồ sơ học thuật châu Âu" (Vân chọn 03/12/2026, dựng lại từ bản Gemini).
    Các phần (giới thiệu Holland, 01 nhóm sở thích, 02 mức độ, 03 ngành, 04 đọc thêm, 05 bước tiếp theo, lưu báo cáo, lưu ý)
    hiện theo thứ tự và bật/tắt ở admin "Báo cáo khách" (App\Modules\Assessment\Support\ReportLayout).
    Tiêu đề "Báo cáo kết quả trắc nghiệm" đứng trước phần đầu tiên không phải phần giới thiệu.
    Dùng ở trang /bao-cao (lần đầu) và khi tải lại (ReportController::view). In ra PDF bằng trình duyệt: public/css/bao-cao.css (@media print).
    Không họ tên, không mã báo cáo, không điểm số, không %.
--}}
@php
    $titleShown = false;
@endphp

<article class="rp" data-report-body>
    @include('public.report.cover', ['report' => $report])
    @include('public.report.print-header')

    @foreach (\App\Modules\Assessment\Support\ReportLayout::visibleSections() as $section)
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
