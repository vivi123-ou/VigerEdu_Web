{{--
    Khối "6 nhóm Holland": đoạn giới thiệu, hình lục giác (ảnh chọn ở admin, chỉnh độ rộng) kèm nội dung cạnh hình,
    rồi 6 thẻ R, I, A, S, E, C: tên và mô tả nhóm sửa trực tiếp trên trang (mục "Mô tả 6 nhóm Holland"), màu nhóm như trong báo cáo, vài ngành tại Đức từ danh mục.
--}}
@php
    use App\Modules\Assessment\Support\GroupMajors;
    use App\Modules\Assessment\Support\ReportLayout;
    use App\Support\PageEditor;

    $data = $block['data'];
    $headingId = 'khoi-'.$block['id'];
    $editing = PageEditor::active();
    $english = ['R' => 'Realistic', 'I' => 'Investigative', 'A' => 'Artistic', 'S' => 'Social', 'E' => 'Enterprising', 'C' => 'Conventional'];
    $image = media_url($data['image'] ?? null);
    $width = max(20, min(100, (int) ($data['image_width'] ?? 100)));
    $hasBody = $editing || filled(strip_tags((string) ($data['body'] ?? '')));
    $majors = ($data['show_majors'] ?? false) ? GroupMajors::forLanding((int) ($data['majors_count'] ?? 3)) : [];
@endphp
<section @class(['section', 'lp-sec', 'section--soft' => $soft ?? false]) aria-labelledby="{{ $headingId }}">
    <div class="container">
        <div class="section__head lp-head">
            <h2 id="{{ $headingId }}" class="section__title">{{ ed_block($block, 'title', 'Tiêu đề khối') }}</h2>
            @if ($editing || filled($data['intro'] ?? null))
                <p class="section__lead">{{ ed_block($block, 'intro', 'Đoạn giới thiệu') }}</p>
            @endif
        </div>

        @if ($image || $hasBody || $editing)
            <div @class(['lp-hex', 'lp-hex--solo' => ! $hasBody])>
                @if ($image)
                    <figure class="lp-figure" style="--img-w:{{ $width }}%">
                        <img src="{{ $image }}" alt="{{ $data['image_caption'] ?? '' }}" loading="lazy" {{ PageEditor::imageAttributes('block:'.$block['id'].':image', $data['image'] ?? '') }}>
                        @if ($editing || filled($data['image_caption'] ?? null))
                            <figcaption>{{ ed_block($block, 'image_caption', 'Chú thích dưới hình') }}</figcaption>
                        @endif
                    </figure>
                @elseif ($editing)
                    <div class="ed-image-empty" {{ PageEditor::imageAttributes('block:'.$block['id'].':image', '') }}>+ Bấm để thêm hình lục giác</div>
                @endif
                @if ($hasBody)
                    <div class="rich lp-hex__body">{{ ed_block($block, 'body', 'Nội dung cạnh hình', rich: true) }}</div>
                @endif
            </div>
        @endif

        <ul class="lp-groups">
            @foreach ($english as $letter => $name)
                <li class="lp-group" style="--g:{{ ReportLayout::GROUPS[$letter][2] }}">
                    <div class="lp-group__top">
                        <span class="lp-group__letter" aria-hidden="true">{{ $letter }}</span>
                        <div>
                            <h3 class="lp-group__name">{{ ed("group_name_{$letter}", $letter, 'Tên nhóm') }}</h3>
                            <span class="lp-group__en">{{ $name }}</span>
                        </div>
                    </div>
                    <p class="lp-group__desc">{{ ed("group_desc_{$letter}", null, 'Mô tả nhóm') }}</p>
                    @if (! empty($majors[$letter]))
                        <div class="lp-group__majors">
                            <span>{{ ($data['majors_label'] ?? '') ?: 'Ngành tại Đức nên tìm hiểu' }}</span>
                            <ul>
                                @foreach ($majors[$letter] as $major)
                                    <li>{{ $major['name_vi'] }}@if (filled($major['name_de']))<small>{{ $major['name_de'] }}</small>@endif</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
</section>
