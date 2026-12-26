@php
  $siteName = \App\Models\Setting::get('site_name', 'VIGER.EDU.VN');
  $siteSlogan = \App\Models\Setting::get('site_slogan', 'From Vietnam to Europe');
  $siteLogo = \App\Models\Setting::get('site_logo', 'img/logo.png');
  $footerDesc = app()->isLocale(config('app.supported_locales')[0])
    ? \App\Models\Setting::get('footer_description', __('messages.footer_description'))
    : __('messages.footer_description');
  $facebookUrl = \App\Models\Setting::get('social_facebook', 'https://www.facebook.com/duhocVIGER');
  $youtubeUrl = \App\Models\Setting::get('social_youtube', 'https://www.youtube.com/@SPN.Invest');
  $tiktokUrl = \App\Models\Setting::get('social_tiktok', 'https://www.tiktok.com/@spn.invest');
  $contactEmail = \App\Support\ContactPage::get('contact_email'); // dùng chung với trang Liên hệ
  // Địa chỉ + điện thoại: dùng chung với trang Liên hệ (admin > Trang Liên hệ > Thông tin liên hệ), trống thì ẩn
  try {
    $footAddress = \App\Support\ContactPage::get('contact_address');
    $footPhones = collect(preg_split('/\s+-\s+|[,;\/]/', (string) \App\Support\ContactPage::get('contact_phone')))
      ->map(fn ($p) => trim($p))->filter()
      ->map(fn ($p) => '<a href="tel:'.e(preg_replace('/[^0-9+]/', '', $p)).'">'.e($p).'</a>')
      ->implode(' - ');
  } catch (\Throwable) {
    $footAddress = null;
    $footPhones = '';
  }
  // Website: tên miền của chính trang (APP_URL), bỏ www.
  $footWebsite = preg_replace('/^www\./', '', (string) parse_url(url('/'), PHP_URL_HOST));
  $copyright = \App\Models\Setting::get('footer_copyright', 'Copyright © ' . date('Y') . ' VIGER.EDU.VN. All rights reserved.');
@endphp

<footer class="foot">
  <div class="foot-container">
    <!-- Cột trái: Logo + Text + Socials -->
    <div class="foot-left animate-hidden">
      <a class="brand foot-brand" href="{{ localized_url('/') }}">
        <img src="{{ \Illuminate\Support\Str::startsWith($siteLogo, ['http', '/']) ? $siteLogo : asset($siteLogo) }}" alt="Logo" />
        <div
          class="brand-text"
          style="display: flex; flex-direction: column; line-height: 1.2"
        >
          <span id="brand-title">{{ $siteName }}</span>
          <span id="brand-sub">{{ $siteSlogan }}</span>
        </div>
      </a>
      <p class="foot-desc">
        {{ $footerDesc }}
      </p>
      <div class="foot-socials">
        @if ($facebookUrl)
          <a href="{{ $facebookUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Facebook">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor">
              <path
                d="M22.675 0h-21.35c-.732 0-1.325.593-1.325 1.325v21.351c0 .731.593 1.324 1.325 1.324h11.495v-9.294h-3.128v-3.622h3.128v-2.671c0-3.1 1.893-4.788 4.659-4.788 1.325 0 2.463.099 2.795.143v3.24l-1.918.001c-1.504 0-1.795.715-1.795 1.763v2.313h3.587l-.467 3.622h-3.12v9.293h6.116c.73 0 1.323-.593 1.323-1.325v-21.35c0-.732-.593-1.325-1.325-1.325z"
              />
            </svg>
          </a>
        @endif

        @if ($youtubeUrl)
          <a href="{{ $youtubeUrl }}" target="_blank" rel="noopener noreferrer" aria-label="YouTube">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor">
              <path
                d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.5 12 3.5 12 3.5s-7.505 0-9.377.55a3.016 3.016 0 0 0-2.122 2.136C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.55 9.376.55 9.376.55s7.505 0 9.377-.55a3.016 3.016 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"
              />
            </svg>
          </a>
        @endif

        @if ($tiktokUrl)
          <a href="{{ $tiktokUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Tiktok">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor">
              <path
                d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z"
              />
            </svg>
          </a>
        @endif

      </div>
    </div>

    <!-- Cột phải: Links -->
    <div class="foot-right animate-hidden delay-100">
      <nav class="foot-nav">
        <a href="{{ localized_url('/ve-chung-toi') }}">{{ __('messages.about_us') }}</a>
        <a href="{{ localized_url('/giao-duc-tai-duc') }}">{{ __('messages.education') }}</a>
        <a href="{{ localized_url('/tu-van') }}">{{ __('messages.consulting') }}</a>
        <a href="{{ localized_url('/chuong-trinh-hoc') }}">{{ __('messages.programs') }}</a>
        <a href="{{ localized_url('/blog') }}">{{ __('messages.blog') }}</a>
      </nav>
      @if (filled($footAddress) || filled($footPhones) || filled($contactEmail) || filled($footWebsite))
        <ul class="foot-contact">
          @if (filled($footAddress))
            <li>
              <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
              <span><strong>{{ __('contact.address') }}:</strong> {!! nl2br(e($footAddress), false) !!}</span>
            </li>
          @endif
          @if (filled($footPhones))
            <li>
              <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
              <span><strong>Tel:</strong> {!! $footPhones !!}</span>
            </li>
          @endif
          @if (filled($contactEmail))
            <li>
              <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
              <span><strong>Email:</strong> <a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a></span>
            </li>
          @endif
          @if (filled($footWebsite))
            <li>
              <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><path d="M2 12h20"></path><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path></svg>
              <span><strong>Web:</strong> <a href="{{ url('/') }}">{{ $footWebsite }}</a></span>
            </li>
          @endif
        </ul>
      @endif
    </div>

    <div class="foot-copy animate-hidden delay-200">
      {{ $copyright }}
    </div>
  </div>
</footer>
