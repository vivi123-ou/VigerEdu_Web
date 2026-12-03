{{-- Khối "Chữ và ảnh": nội dung có định dạng, ảnh bên trái hoặc phải (độ rộng ảnh chỉnh ở admin), chú thích ảnh, nút bấm (không bắt buộc). --}}
@php
    use App\Support\PageEditor;

    $data = $block['data'];
    $headingId = 'khoi-'.$block['id'];
    $image = media_url($data['image'] ?? null);
    $editing = PageEditor::active();
    $width = max(20, min(100, (int) ($data['image_width'] ?? 100)));
@endphp
<section @class(['section', 'lp-sec', 'section--soft' => $soft ?? false]) aria-labelledby="{{ $headingId }}">
    <div @class(['container', 'text-image', 'text-image--left' => ($data['image_side'] ?? 'right') === 'left', 'text-image--no-image' => ! $image && ! $editing])>
        <div class="text-image__body">
            @if ($editing || filled($data['title'] ?? null))
                <h2 id="{{ $headingId }}" class="section__title">{{ ed_block($block, 'title', 'Tiêu đề khối') }}</h2>
            @endif
            <div class="rich">{{ ed_block($block, 'body', 'Nội dung', rich: true) }}</div>
            @if (filled($data['button_text'] ?? null) && filled($data['button_url'] ?? null))
                <a class="btn btn--ghost" href="{{ $data['button_url'] }}">{{ $data['button_text'] }}</a>
            @endif
        </div>
        @if ($image)
            <figure class="lp-figure" style="--img-w:{{ $width }}%">
                <img class="text-image__img" src="{{ $image }}" alt="{{ $data['image_alt'] ?? '' }}" loading="lazy" {{ PageEditor::imageAttributes('block:'.$block['id'].':image', $data['image'] ?? '') }}>
                @if ($editing || filled($data['image_caption'] ?? null))
                    <figcaption>{{ ed_block($block, 'image_caption', 'Chú thích dưới ảnh') }}</figcaption>
                @endif
            </figure>
        @elseif ($editing)
            <div class="ed-image-empty" {{ PageEditor::imageAttributes('block:'.$block['id'].':image', '') }}>+ Bấm để thêm ảnh</div>
        @endif
    </div>
</section>
