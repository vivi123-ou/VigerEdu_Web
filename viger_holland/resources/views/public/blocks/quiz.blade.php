{{--
    Khối "Bài làm trông thế nào": bên trái là thẻ câu hỏi mẫu với 5 mức sao (tên 5 mức lấy đúng từ cài đặt bài test),
    bên phải là đoạn giới thiệu và vài ý ngắn; dưới cùng là dòng lưu ý. Thẻ mẫu chỉ để xem, bấm sao chỉ đổi hình, không lưu gì.
--}}
@php
    use App\Modules\Assessment\Support\TestConfig;
    use App\Support\PageEditor;

    $data = $block['data'];
    $headingId = 'khoi-'.$block['id'];
    $editing = PageEditor::active();
    $fill ??= fn ($html) => $html;
    $labels = array_values((array) TestConfig::get('likert_labels'));
    $items = array_filter($data['items'] ?? [], fn ($item) => filled($item['title'] ?? null));
    $demoLevel = 4;
@endphp
<section @class(['section', 'lp-sec', 'section--soft' => $soft ?? false]) aria-labelledby="{{ $headingId }}">
    <div class="container lp-quiz">
        <div class="lp-quiz__text">
            <h2 id="{{ $headingId }}" class="section__title">{{ ed_block($block, 'title', 'Tiêu đề khối') }}</h2>
            @if ($editing || filled($data['intro'] ?? null))
                <p class="section__lead">{{ $fill(ed_block($block, 'intro', 'Đoạn giới thiệu')) }}</p>
            @endif
            @if ($items)
                <ul class="lp-facts">
                    @foreach ($items as $i => $item)
                        <li>
                            <b>{{ $fill(ed_block($block, "items.{$i}.title", 'Ý chính')) }}</b>
                            @if ($editing || filled($item['text'] ?? null))
                                <span>{{ $fill(ed_block($block, "items.{$i}.text", 'Giải thích ngắn')) }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        @if ($editing || filled($data['question'] ?? null))
            <div class="lp-demo" data-demo-stars>
                <div class="lp-demo__bar"><span></span><span></span><span></span><em>Câu hỏi mẫu</em></div>
                <div class="lp-demo__body">
                    <p class="lp-demo__q"><span>1</span>{{ ed_block($block, 'question', 'Câu hỏi mẫu') }}</p>
                    <div class="lp-demo__stars" role="img" aria-label="Ví dụ: chọn {{ $demoLevel }} sao, {{ $labels[$demoLevel - 1] ?? '' }}">
                        @for ($s = 1; $s <= 5; $s++)
                            <button type="button" tabindex="-1" aria-hidden="true" data-level="{{ $s }}" data-label="{{ $labels[$s - 1] ?? '' }}" @class(['on' => $s <= $demoLevel])>
                                <svg><use href="#star"/></svg>
                            </button>
                        @endfor
                    </div>
                    <p class="lp-demo__label" data-demo-label>{{ $labels[$demoLevel - 1] ?? '' }}</p>
                    <ol class="lp-demo__scale">
                        @foreach ($labels as $s => $label)
                            <li><b>{{ $s + 1 }}</b> {{ $label }}</li>
                        @endforeach
                    </ol>
                </div>
            </div>
        @endif

        @if ($editing || filled($data['note'] ?? null))
            <p class="lp-quiz__note">{{ ed_block($block, 'note', 'Dòng lưu ý dưới khối') }}</p>
        @endif
    </div>
</section>

@once
    @push('scripts')
        <script>
            // Thẻ câu hỏi mẫu: bấm sao để thấy tên mức thay đổi (chỉ minh họa, không gửi gì lên máy chủ).
            document.querySelectorAll('[data-demo-stars]').forEach(function (card) {
                var stars = card.querySelectorAll('[data-level]');
                var label = card.querySelector('[data-demo-label]');
                stars.forEach(function (star) {
                    star.addEventListener('click', function () {
                        var level = Number(star.dataset.level);
                        stars.forEach(function (other) { other.classList.toggle('on', Number(other.dataset.level) <= level); });
                        if (label) { label.textContent = star.dataset.label; }
                    });
                });
            });
        </script>
    @endpush
@endonce
