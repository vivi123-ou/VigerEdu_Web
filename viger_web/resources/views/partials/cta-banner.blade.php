{{-- Banner Holland dùng chung (dưới khối kêu gọi cuối trang và ở sidebar bài viết).
     $bannerClass: class thêm cho khung bao, vd. cta-banner-wrap--sidebar --}}
@php
  $ctaBannerImage = \App\Support\CtaSection::bannerImageUrl();
  $ctaBannerUrl = \App\Support\CtaSection::bannerUrl();
  $ctaBannerExternal = ! str_starts_with($ctaBannerUrl, '/');
  $ctaBannerAlt = \App\Support\CtaSection::get('cta_banner_alt');
@endphp
<div class="cta-banner-wrap {{ $bannerClass ?? '' }} animate-hidden">
  <a
    class="cta-banner {{ $ctaBannerImage ? 'cta-banner--image' : 'cta-banner--text' }}"
    href="{{ $ctaBannerExternal ? $ctaBannerUrl : localized_url($ctaBannerUrl) }}"
    @if ($ctaBannerExternal) target="_blank" rel="noopener" @endif
    aria-label="{{ $ctaBannerAlt }}"
  >
    @if ($ctaBannerImage)
      <img src="{{ $ctaBannerImage }}" alt="{{ $ctaBannerAlt }}" loading="lazy" />
    @else
      <span class="cta-banner-title">{{ $ctaBannerAlt }}</span>
      <span class="cta-banner-go">{{ app()->getLocale() === 'en' ? 'Take the test' : 'Làm trắc nghiệm' }} →</span>
    @endif
  </a>
</div>
