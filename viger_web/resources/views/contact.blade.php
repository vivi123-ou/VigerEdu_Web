@extends('layouts.app')

@section('title', __('contact.page_title'))

@use('App\Support\ContactPage')

@php
  // Nội dung trang lấy từ admin (Filament > Trang Liên hệ), rỗng thì dùng mặc định
  $c = ContactPage::all();
  $phoneHtml = collect(preg_split('/\s+-\s+|[,;\/]/', (string) $c['contact_phone']))->map(fn ($p) => trim($p))->filter()
    ->map(fn ($p) => '<a href="tel:'.e(preg_replace('/[^0-9+]/', '', $p)).'">'.e($p).'</a>')->implode(' - ');

  // 3 thẻ thông tin đầu tiên. 'icon' là phần bên trong thẻ <svg>.
  $contactCards = [
    [
      'label' => __('contact.phone'),
      'value' => $phoneHtml,
      'raw'   => true,
      'size'  => '1.2rem',
      'icon'  => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>',
    ],
    [
      'label' => __('contact.email'),
      'value' => $c['contact_email'],
      'href'  => 'mailto:'.$c['contact_email'],
      'size'  => '1.1rem',
      'icon'  => '<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline>',
    ],
    [
      'label' => __('contact.address'),
      'value' => nl2br(e($c['contact_address']), false), // đã escape, giữ xuống dòng
      'raw'   => true,
      'size'  => '1rem',
      'icon'  => '<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle>',
    ],
  ];

  // Mạng xã hội: [url, path của icon]
  $socials = [
    [$c['social_facebook'], 'M16 8.049c0-4.446-3.582-8.05-8-8.05C3.58 0-.002 3.603-.002 8.05c0 4.017 2.926 7.347 6.75 7.951v-5.625h-2.03V8.05H6.75V6.275c0-2.017 1.195-3.131 3.022-3.131.876 0 1.791.157 1.791.157v1.98h-1.009c-.993 0-1.303.621-1.303 1.258v1.51h2.218l-.354 2.326H9.25V16c3.824-.604 6.75-3.934 6.75-7.951'],
    [$c['social_tiktok'], 'M9 0h1.98c.144.715.54 1.617 1.235 2.512C12.895 3.389 13.797 4 15 4v2c-1.753 0-3.07-.814-4-1.829V11a5 5 0 1 1-5-5v2a3 3 0 1 0 3 3V0Z'],
    [$c['social_youtube'], 'M8.051 1.999h.089c.822.003 4.987.033 6.11.335a2.01 2.01 0 0 1 1.415 1.42c.101.38.172.883.22 1.402l.01.104.022.26.008.104c.065.914.073 1.77.074 1.957v.075c-.001.194-.01 1.052-.072 1.953l-.008.106-.022.26-.01.104c-.048.519-.119 1.023-.22 1.402a2.007 2.007 0 0 1-1.415 1.42c-1.16.312-5.569.334-6.18.335h-.142c-.309 0-1.587-.006-2.927-.052l-.17-.006-.087-.004-.171-.007-.171-.007c-1.11-.049-2.167-.128-2.654-.26a2.007 2.007 0 0 1-1.415-1.419c-.111-.417-.185-.986-.235-1.558L.09 9.82l-.008-.104A31.4 31.4 0 0 1 0 7.68v-.123c.002-.215.01-.958.064-1.778l.007-.103.003-.052.008-.104.022-.26.01-.104c.048-.519.119-1.023.22-1.402a2.007 2.007 0 0 1 1.415-1.42c.487-.13 1.544-.21 2.654-.26l.17-.007.172-.006.086-.003.171-.007A99.788 99.788 0 0 1 7.858 2h.193zM6.4 5.209v4.818l4.157-2.408L6.4 5.209z'],
  ];

  // Style dùng chung cho các ô nhập liệu của form
  $inputStyle = 'width: 100%; background: rgba(255, 255, 255, 0.1); border: 1px solid rgba(255, 255, 255, 0.2); color: white; padding: 14px 20px; border-radius: var(--radius-xl); font-size: 0.95rem; font-family: inherit; outline: none;';
@endphp

@section('content')
  <!-- HEADER BANNER -->
  <section
    class="cta-section animate-hidden"
    style="
      margin: 0;
      border-radius: 0;
      padding: 10rem 0 6rem;
      background-image:
        linear-gradient(
          to bottom,
          rgba(20, 20, 20, 0.95) 0%,
          rgba(193, 18, 31, 0.85) 50%,
          rgba(255, 183, 3, 0.7) 100%
        ),
        url('{{ ContactPage::imageUrl($c['contact_hero_image'], ContactPage::DEFAULT_HERO_IMAGE) }}');
      background-size: cover;
      background-position: center;
      border-bottom: 4px solid var(--accent-alt);
    "
  >
    <div class="page-container">
      <div class="text-center animate-hidden">
        <div class="section-pretitle" style="justify-content: center; margin-bottom: 1rem">
          <span style="color: var(--accent-alt); font-size: 0.9rem; text-transform: uppercase; letter-spacing: 1px;"
            >{{ $c['contact_hero_pretitle'] }}</span
          >
        </div>
        <h1 class="hero-heading" style="color: white">{{ $c['contact_hero_title'] }}</h1>
        <p class="cta-desc" style="max-width: 600px; margin: 1.5rem auto 0; font-weight: 300">
          {{ $c['contact_hero_description'] }}
        </p>
      </div>
    </div>
  </section>

  <!-- LIÊN HỆ: trái = khung nhập thông tin (hiện trước trên điện thoại), phải = thông tin liên lạc -->
  <section id="dang-ky" style="padding: 5rem 0; background-color: var(--bg-main)">
    <div class="page-container contact-layout">
      <!-- Cột trái: khung nhập thông tin -->
      <div class="cta-section contact-form-panel animate-hidden">
      <div class="cta-content">
        <div class="section-pretitle" style="justify-content: center; margin-bottom: 1rem">
          <span style="color: var(--accent-alt); font-size: 0.9rem; text-transform: uppercase; letter-spacing: 1px;"
            >{{ $c['contact_form_pretitle'] }}</span
          >
        </div>
        <h2 class="cta-title">{!! ContactPage::highlight($c['contact_form_title']) !!}</h2>
        <p class="cta-desc">
          {{ $c['contact_form_description'] }}
        </p>
      </div>

      <div style="background: rgba(255, 255, 255, 0.05); padding: 2.5rem; border-radius: var(--radius-2xl); border: 1px solid rgba(255, 255, 255, 0.1); backdrop-filter: blur(10px);">

        {{-- Thông báo gửi thành công --}}
        @if (session('status'))
          <div style="margin-bottom: 1.5rem; padding: 14px 20px; border-radius: var(--radius-xl); background: rgba(72, 187, 120, 0.2); border: 1px solid rgba(72, 187, 120, 0.5); color: #fff; text-align: center;">
            {{ session('status') }}
          </div>
        @endif

        <form action="{{ localized_url('/lien-he') }}" method="POST">
          @csrf

          <div style="margin-bottom: 1.5rem">
            <input type="text" name="name" value="{{ old('name') }}" placeholder="{{ __('contact.name_placeholder') }}" required style="{{ $inputStyle }}" />
            @error('name')<small style="color: #ffb4b4">{{ $message }}</small>@enderror
          </div>

          <div style="margin-bottom: 1.5rem">
            <input type="email" name="email" value="{{ old('email') }}" placeholder="{{ __('contact.email_placeholder') }}" required style="{{ $inputStyle }}" />
            @error('email')<small style="color: #ffb4b4">{{ $message }}</small>@enderror
          </div>

          <div style="margin-bottom: 1.5rem">
            <input type="tel" name="phone" value="{{ old('phone') }}" placeholder="{{ __('contact.phone_placeholder') }}" required style="{{ $inputStyle }}" />
            @error('phone')<small style="color: #ffb4b4">{{ $message }}</small>@enderror
          </div>

          <div style="margin-bottom: 1.5rem">
            <textarea name="message" rows="4" placeholder="{{ __('contact.message_placeholder') }}" style="{{ $inputStyle }}">{{ old('message') }}</textarea>
            @error('message')<small style="color: #ffb4b4">{{ $message }}</small>@enderror
          </div>

          @if (\App\Rules\Turnstile::enabled())
            {{-- Cloudflare Turnstile chống bot; token được kiểm tra lại ở ContactController --}}
            @push('scripts')
              <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
            @endpush
            <div style="margin-bottom: 1rem; text-align: center">
              <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}" data-language="{{ app()->getLocale() }}" data-theme="dark"></div>
              @error('cf-turnstile-response')<small style="color: #ffb4b4">{{ $message }}</small>@enderror
            </div>
          @endif

          <div style="text-align: center; margin-top: 2rem">
            <button type="submit" class="btn-red" style="width: 100%; padding: 14px 40px; font-size: 1.05rem">
              {{ $c['contact_form_button'] }}
            </button>
            <p style="margin-top: 12px; font-size: 0.85rem; line-height: 1.5; color: var(--accent-alt)">
              {{ \App\Http\Controllers\ContactController::consentText() }}
            </p>
          </div>
        </form>
      </div>
      </div>

      <!-- Cột phải: thông tin liên lạc -->
      <div class="contact-info-panel animate-hidden delay-100">
          <h2
            class="about-heading"
            style="font-size: clamp(1.75rem, 3vw, 2.25rem); line-height: 1.25; margin-bottom: 2rem; color: var(--text-primary);"
          >
            {{ $c['contact_heading'] }}<br />
            <span style="color: var(--accent-main)">{{ $c['contact_heading_highlight'] }}</span>
          </h2>

          <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.5rem;">
            @foreach ($contactCards as $card)
              <div
                class="timeline-step"
                style="display: flex; flex-direction: column; align-items: flex-start; background: var(--bg-white);"
              >
                <div style="width: 48px; height: 48px; background: rgba(193, 18, 31, 0.1); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: var(--accent-main); margin-bottom: 1.25rem;">
                  <svg
                    xmlns="http://www.w3.org/2000/svg"
                    width="24"
                    height="24"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                  >
                    {!! $card['icon'] !!}
                  </svg>
                </div>
                <p style="font-size: 0.9rem; color: var(--text-muted); font-weight: 600; margin-bottom: 0.5rem; text-transform: uppercase;">
                  {{ $card['label'] }}
                </p>
                <p style="font-size: {{ $card['size'] }}; font-weight: 700; color: var(--text-primary); margin: 0; line-height: 1.5;">
                  @if (isset($card['href']))
                    <a href="{{ $card['href'] }}">{{ $card['value'] }}</a>
                  @elseif (!empty($card['raw']))
                    {!! $card['value'] !!}
                  @else
                    {{ $card['value'] }}
                  @endif
                </p>
              </div>
            @endforeach

            <!-- Thẻ 4: MXH -->
            <div
              class="timeline-step"
              style="display: flex; flex-direction: column; align-items: flex-start; justify-content: space-between; background: var(--bg-white);"
            >
              <div>
                <p style="font-size: 0.9rem; color: var(--text-muted); font-weight: 600; margin-bottom: 1.25rem; text-transform: uppercase;">
                  {{ __('contact.social') }}
                </p>
                <div style="display: flex; gap: 1rem">
                  @foreach ($socials as [$url, $path])
                    <a href="{{ $url }}" class="contact-social-btn" target="_blank" rel="noopener">
                      <svg
                        xmlns="http://www.w3.org/2000/svg"
                        width="18"
                        height="18"
                        fill="currentColor"
                        viewBox="0 0 16 16"
                      >
                        <path d="{{ $path }}" />
                      </svg>
                    </a>
                  @endforeach
                </div>
              </div>
            </div>
          </div>
      </div>
    </div>
  </section>

  @push('styles')
    <style>
      .contact-layout { display: grid; grid-template-columns: 1fr; gap: 3rem; align-items: start; }
      @media (min-width: 1024px) { .contact-layout { grid-template-columns: 1fr 1fr; } }
      .contact-form-panel { margin: 0; padding: 3rem 1.5rem; }
      @media (min-width: 768px) { .contact-form-panel { padding: 3rem 2.5rem; } }
      .contact-form-panel .cta-title { font-size: clamp(1.75rem, 3vw, 2.25rem); }
      .contact-form-panel .cta-desc { margin-bottom: 2rem; }
    </style>
  @endpush

  <!-- MAP SECTION -->
  @php $mapSrc = ContactPage::mapSrc($c['contact_map_url']); @endphp
  @if ($c['contact_show_map'] === '1' && $mapSrc)
  <section style="padding: 6rem 0; background-color: var(--bg-white)">
    <div class="page-container">
      <div
        class="animate-hidden"
        style="border-radius: var(--radius-2xl); overflow: hidden; box-shadow: var(--shadow-xl); border: 1px solid var(--border-light); height: 450px;"
      >
        <iframe
          src="{{ $mapSrc }}"
          width="100%"
          height="100%"
          style="border: 0"
          allowfullscreen=""
          loading="lazy"
          referrerpolicy="strict-origin-when-cross-origin"
        ></iframe>
      </div>
    </div>
  </section>
  @endif
@endsection

@push('scripts')
  <script src="{{ asset('js/animations.js') }}"></script>
@endpush