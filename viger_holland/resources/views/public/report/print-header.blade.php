{{-- Đầu bản in / PDF: logo + tên + khẩu hiệu bên trái, thông tin liên lạc bên phải. Trên web ẩn (đã có đầu trang của site). --}}
@php
    $contact = array_filter([
        filled(setting('hotline')) ? 'Hotline / Zalo: <strong>'.e(setting('hotline')).'</strong>' : null,
        filled(setting('email')) ? e(setting('email')) : null,
        filled(setting('main_site_url')) ? e(preg_replace('#^https?://(www\.)?#', '', rtrim((string) setting('main_site_url'), '/'))) : null,
    ]);
@endphp
<header class="rp-brand">
    <div class="rp-brand__left">
        <img src="{{ media_url(setting('logo_path', 'img/logo.png')) }}" alt="" width="52" height="52">
        <div>
            <div class="rp-brand__name">{{ setting('brand_title', setting('site_name', 'VIGER EDU')) }}</div>
            @if (filled(setting('site_tagline')))
                <div class="rp-brand__tag">{{ setting('site_tagline') }}</div>
            @endif
        </div>
    </div>
    <div class="rp-brand__right">
        {!! implode(' · ', $contact) !!}
        @if (filled(setting('address')))
            <br>{{ setting('address') }}
        @endif
    </div>
</header>
