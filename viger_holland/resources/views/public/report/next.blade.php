{{-- 05 Bước tiếp theo: lời mời, chủ đề trao đổi, nút Zalo / gọi (web); bản in thay nút bằng thông tin liên lạc. --}}
@php
    $zalo = (string) setting('zalo');
    $zaloUrl = $zalo === '' ? null : (str_starts_with($zalo, 'http') ? $zalo : 'https://zalo.me/'.preg_replace('/\D/', '', $zalo));
    $topics = array_filter([setting('report_next_topic_1'), setting('report_next_topic_2'), setting('report_next_topic_3')]);
@endphp
<section class="rp-sec">
    @include('public.report.head')
    <div class="rp-next">
        <div>
            @if (filled(setting('report_next_title')))
                <h3>{{ setting('report_next_title') }}</h3>
            @endif
            @if (filled(setting('report_next_text')))
                <p>{{ setting('report_next_text') }}</p>
            @endif
            @if ($topics)
                @if (filled(setting('report_next_topics_heading')))
                    <p class="rp-next__lead">{{ setting('report_next_topics_heading') }}</p>
                @endif
                <ul class="rp-next__topics">
                    @foreach ($topics as $topic)
                        <li>{{ $topic }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
        <div class="rp-next__cta rp-web-only">
            @if ($zaloUrl)
                <a class="rp-btn rp-btn--red" href="{{ $zaloUrl }}" target="_blank" rel="noopener" data-track="cta_zalo_clicked">{{ setting('report_zalo_button', 'Nhắn Zalo để trao đổi thêm') }}</a>
            @endif
            @if (filled(setting('hotline')))
                <a class="rp-btn rp-btn--light" data-track="cta_call_clicked" href="tel:{{ preg_replace('/[^\d+]/', '', (string) setting('hotline')) }}"><svg class="ic"><use href="#i-phone"/></svg>{{ setting('hotline') }}</a>
            @endif
        </div>
        <div class="rp-next__print rp-print-only">
            <strong>{{ setting('report_print_contact_title', 'Liên hệ chuyên viên VIGER EDU') }}</strong>
            @if (filled(setting('hotline')))<span>Hotline / Zalo: <b>{{ setting('hotline') }}</b></span>@endif
            @if (filled(setting('email')))<span>Email: {{ setting('email') }}</span>@endif
            @if (filled(setting('address')))<span>{{ setting('address') }}</span>@endif
        </div>
    </div>
</section>
