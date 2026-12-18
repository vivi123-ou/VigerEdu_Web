<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
  <head>
    <meta charset="utf-8" />
    <meta
      name="viewport"
      content="width=device-width, initial-scale=1, viewport-fit=cover"
    />
    <meta
      name="description"
      content="VIGER.EDU.VN — From Vietnam to Europe. Expert German education consultancy for Vietnamese students seeking world-class academic opportunities in Germany."
    />
    <meta name="csrf-token" content="{{ csrf_token() }}" />

    {{-- Các bản ngôn ngữ của trang này (/... và /en/...) --}}
    @foreach (config('app.supported_locales') as $locale)
      <link rel="alternate" hreflang="{{ $locale }}" href="{{ \App\Support\LocalizedUrl::switchTo($locale) }}" />
    @endforeach

    {{-- Tương đương layout:title-pattern="$CONTENT_TITLE - $LAYOUT_TITLE" --}}
    <title>@hasSection('title')@yield('title') - @endif VIGER.EDU.VN</title>

    {{-- Open Graph / Twitter Card: ảnh xem trước khi chia sẻ link (Facebook, Zalo, Messenger...) --}}
    @php
      $ogTitle = trim($__env->yieldContent('og_title')) ?: (trim($__env->yieldContent('title')) ? trim($__env->yieldContent('title')) . ' - VIGER.EDU.VN' : 'VIGER.EDU.VN');
      $ogDescription = trim($__env->yieldContent('og_description')) ?: 'VIGER.EDU.VN — From Vietnam to Europe. Expert German education consultancy for Vietnamese students seeking world-class academic opportunities in Germany.';
      $ogImageSrc = trim($__env->yieldContent('og_image')) ?: asset('img/logo.png');
    @endphp
    <meta property="og:type" content="website" />
    <meta property="og:site_name" content="VIGER.EDU.VN" />
    <meta property="og:title" content="{{ $ogTitle }}" />
    <meta property="og:description" content="{{ $ogDescription }}" />
    <meta property="og:url" content="{{ url()->current() }}" />
    <meta property="og:image" content="{{ $ogImageSrc }}" />
    <meta name="twitter:card" content="summary_large_image" />
    <meta name="twitter:title" content="{{ $ogTitle }}" />
    <meta name="twitter:description" content="{{ $ogDescription }}" />
    <meta name="twitter:image" content="{{ $ogImageSrc }}" />

    <link rel="icon" type="image/png" href="{{ asset('img/favicon.png') }}" />
    <link href="{{ asset('styles.css') }}?v={{ filemtime(public_path('styles.css')) }}" rel="stylesheet" />
    <link href="{{ asset('css/chatbot.css') }}?v={{ filemtime(public_path('css/chatbot.css')) }}" rel="stylesheet" />
    <link href="{{ asset('css/back-to-top.css') }}" rel="stylesheet" />

    {{-- CSS riêng của từng trang --}}
    @stack('styles')
    @include('partials.google-analytics')
  </head>

  <body>
    {{-- Header --}}
    @include('partials.header')

    {{-- Nội dung chính (layout:fragment="content") --}}
    @yield('content')

    {{-- Footer --}}
    @include('partials.footer')

    {{-- Chatbot AI (nút nổi góc phải dưới) --}}
    @include('partials.chatbot')
    @include('partials.back-to-top')

    {{-- JS chung --}}
    <script src="{{ asset('js/main.js') }}"></script>
    <script src="{{ asset('js/chatbot.js') }}?v={{ filemtime(public_path('js/chatbot.js')) }}"></script>
    <script src="{{ asset('js/back-to-top.js') }}"></script>

    {{-- JS riêng của từng trang (layout:fragment="scripts") --}}
    @stack('scripts')
  </body>
</html>