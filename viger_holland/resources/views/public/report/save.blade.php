{{-- Lưu báo cáo (chỉ trên web, ẩn khi in): "Tải PDF" (in của trình duyệt) và "Gửi báo cáo vào email" (đúng email đã nhập mã). --}}
<section class="rp-save rp-web-only" data-report-save data-email-url="{{ route('report.email') }}">
    <div class="rp-save__text">
        <strong>{{ $section['title'] }}</strong>
        @if (filled(setting('report_save_text', 'Báo cáo chỉ xem được trên thẻ này. Bạn có thể lưu lại để xem sau.')))
            <span>{{ setting('report_save_text', 'Báo cáo chỉ xem được trên thẻ này. Bạn có thể lưu lại để xem sau.') }}</span>
        @endif
    </div>
    <div class="rp-save__btns">
        <button type="button" class="rp-btn rp-btn--outline" data-report-print data-track="report_pdf_clicked">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3v12m0 0-4-4m4 4 4-4M5 21h14"/></svg>
            {{ setting('report_pdf_button', 'Tải PDF') }}
        </button>
        <button type="button" class="rp-btn rp-btn--outline" data-report-email>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/></svg>
            {{ setting('report_email_button', 'Gửi báo cáo vào email') }}
        </button>
    </div>
    <p class="rp-save__msg" data-report-email-msg role="status" hidden></p>
    @if (filled(setting('report_pdf_hint', 'Bấm “Tải PDF” rồi chọn “Lưu thành PDF” trong hộp in của trình duyệt.')))
        <p class="rp-save__hint">{{ setting('report_pdf_hint', 'Bấm “Tải PDF” rồi chọn “Lưu thành PDF” trong hộp in của trình duyệt.') }}</p>
    @endif
</section>
