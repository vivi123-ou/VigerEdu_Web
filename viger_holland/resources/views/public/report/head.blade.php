{{-- Tiêu đề một phần: số thứ tự (nếu có) + tên phần do admin đặt. Biến: $section --}}
<div class="rp-head">
    @if ($section['no'])
        <span class="rp-head__no">{{ $section['no'] }}</span>
    @endif
    <h2 class="rp-head__title">{{ $section['title'] }}</h2>
</div>
