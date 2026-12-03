{{--
    Phần giới thiệu Holland trước kết quả (yêu cầu của Thầy 03/12): đoạn văn admin sửa được (mặc định nguyên văn của Thầy),
    sơ đồ 6 nhóm chèn sau đoạn thứ 2, chân dung John L. Holland (nếu admin chọn ảnh), khẩu hiệu 4 bước.
--}}
@php
    use App\Modules\Assessment\Support\ReportLayout;
    $body = \App\Support\HtmlSanitizer::clean((string) setting('report_intro_body', ReportLayout::INTRO_DEFAULT));
    $parts = array_values(array_filter(preg_split('#(?<=</p>)#i', $body) ?: [], fn ($p) => trim($p) !== ''));
    $before = implode('', array_slice($parts, 0, 2));
    $after = implode('', array_slice($parts, 2));
    $steps = ReportLayout::sloganSteps();
    $portrait = setting('report_intro_portrait');
    $caption = setting('report_intro_portrait_caption', 'John L. Holland (1919–2008)');
@endphp
<section class="rp-intro" aria-labelledby="rp-intro-title">
    @if (filled(setting('report_intro_kicker', 'Trước khi đọc kết quả')))
        <span class="rp-eyebrow">{{ setting('report_intro_kicker', 'Trước khi đọc kết quả') }}</span>
    @endif
    <h2 class="rp-intro__title" id="rp-intro-title">{{ $section['title'] }}</h2>

    <div class="rp-intro__body">{!! $before !!}</div>

    @if (setting('report_intro_diagram', '1') === '1')
        <div @class(['rp-intro__visual', 'rp-intro__visual--portrait' => filled($portrait)])>
            <figure class="rp-card rp-riasec">
                @include('public.report.riasec-diagram')
                <figcaption>{{ setting('report_intro_diagram_caption', 'Sơ đồ 6 nhóm sở thích nghề nghiệp RIASEC') }}</figcaption>
            </figure>
            @if (filled($portrait))
                <figure class="rp-card rp-portrait">
                    <img src="{{ media_url($portrait) }}" alt="{{ $caption }}" loading="lazy">
                    <figcaption>{{ $caption }}</figcaption>
                </figure>
            @endif
        </div>
    @endif

    @if ($after !== '')
        <div class="rp-intro__body">{!! $after !!}</div>
    @endif

    @if ($steps)
        <ol class="rp-flow" aria-label="Các bước định hướng">
            @foreach ($steps as $step)
                <li><span>{{ $loop->iteration }}.</span> {{ $step }}</li>
            @endforeach
        </ol>
    @endif
</section>
