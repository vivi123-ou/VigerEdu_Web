{{-- Lưu ý cuối báo cáo + nút làm lại (web) + ghi chú "chỉ xem trên thẻ này". --}}
<footer class="rp-notes">
    @foreach (\App\Modules\Assessment\Support\ReportLayout::noteParagraphs() as $paragraph)
        <p>{{ $paragraph }}</p>
    @endforeach
    @if (filled(setting('report_tip')))
        <p>{{ setting('report_tip') }}</p>
    @endif
    <div class="rp-notes__tools rp-web-only">
        <form method="post" action="{{ route('test.start') }}">
            @csrf
            <button class="linkbtn" type="submit">{{ setting('report_retake', 'Làm lại với câu hỏi mới') }}</button>
        </form>
        @if (filled(setting('report_once_note')))
            <span>{{ setting('report_once_note') }}</span>
        @endif
    </div>
</footer>
