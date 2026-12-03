{{-- Khối "Nút làm bài cuối trang": tiêu đề, câu ngắn, nút bắt đầu làm bài (giữ nguồn quảng cáo utm như nút ở banner). --}}
@php
    use App\Support\PageEditor;

    $data = $block['data'];
    $headingId = 'khoi-'.$block['id'];
    $editing = PageEditor::active();
    $fill ??= fn ($html) => $html;
@endphp
<section class="lp-cta" aria-labelledby="{{ $headingId }}">
    <div class="container lp-cta__in">
        <h2 id="{{ $headingId }}" class="lp-cta__title">{{ ed_block($block, 'title', 'Tiêu đề khối') }}</h2>
        @if ($editing || filled($data['intro'] ?? null))
            <p class="lp-cta__text">{{ $fill(ed_block($block, 'intro', 'Câu ngắn dưới tiêu đề')) }}</p>
        @endif
        <form method="post" action="{{ route('test.start') }}">
            @csrf
            @foreach ($utm ?? [] as $name => $value)
                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            @endforeach
            <button class="kbtn kbtn--red kbtn--lg" type="submit">
                {{ ($data['button_text'] ?? '') ?: setting('intro_button_text', 'Bắt đầu làm bài') }} <svg class="ic"><use href="#i-arrow-right"/></svg>
            </button>
        </form>
        @if ($editing || filled($data['note'] ?? null))
            <p class="lp-cta__note">{{ ed_block($block, 'note', 'Dòng chữ nhỏ dưới nút') }}</p>
        @endif
    </div>
</section>
