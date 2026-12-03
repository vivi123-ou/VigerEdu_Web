{{-- Tiêu đề kết quả: "Báo cáo kết quả trắc nghiệm", tên 2 nhóm nổi bật, ngày làm bài. Không họ tên, không mã báo cáo. --}}
<section class="rp-banner" aria-label="Tiêu đề báo cáo kết quả">
    <div class="rp-banner__kicker">{{ setting('report_kicker', 'Báo cáo kết quả trắc nghiệm') }}</div>
    <h1 class="rp-banner__title">{{ implode(' và ', $report['names']) }}</h1>
    @if (filled($report['opening']))
        <p class="rp-banner__opening">{{ $report['opening'] }}</p>
    @endif
    @if ($report['completed_at'])
        <div class="rp-banner__meta">Làm bài ngày <strong>{{ $report['completed_at']->timezone(config('app.timezone'))->format('d/m/Y') }}</strong></div>
    @endif
</section>
