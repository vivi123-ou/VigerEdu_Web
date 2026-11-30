{{-- Khối kêu gọi cuối trang dùng chung: quản trị ở Admin > Khối kêu gọi cuối trang (App\Support\CtaSection) --}}
@php
  $cta = \App\Support\CtaSection::all();
@endphp
<section class="cta-section animate-hidden">
  <div class="page-container">
    @if (filled($cta['cta_pretitle']))
      <div class="section-pretitle" style="justify-content: center">
        <span>{{ $cta['cta_pretitle'] }}</span>
      </div>
    @endif
    <h2 class="cta-title">{{ $cta['cta_title'] }}</h2>
    @if (filled($cta['cta_description']))
      <p class="cta-desc">{{ $cta['cta_description'] }}</p>
    @endif
    @if (filled($cta['cta_button_text']))
      <a class="cta-pill" href="{{ localized_url($cta['cta_button_url'] ?: '/lien-he') }}">{{ $cta['cta_button_text'] }}</a>
    @endif
  </div>
</section>

@include('partials.cta-banner')
