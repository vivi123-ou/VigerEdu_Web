@extends('layouts.app')

@use('App\Support\EducationLandingPage')

@php
  // Nội dung quản trị ở Admin > Nội dung Website > Trang Giáo dục tại Đức (App\Support\EducationLandingPage).
  $edu = EducationLandingPage::all();
  $bannerImg = EducationLandingPage::heroImageUrl();
  $overviewImg = EducationLandingPage::imageUrl($edu['edu_landing_overview_image'], EducationLandingPage::DEFAULT_OVERVIEW_IMAGE);
  $features = $edu['edu_landing_features'] ?? [];
@endphp

@section('title', $edu['edu_landing_page_title'])

@section('content')
  <main class="main-content">
    <!-- HEADER BANNER -->
    <section
      class="cta-section animate-hidden"
      style="
        margin: 0;
        border-radius: 0;
        padding: 10rem 0 6rem;
        background-image:
          linear-gradient(135deg, rgba(20, 20, 20, 0.9) 0%, rgba(193, 18, 31, 0.8) 100%),
          url('{{ $bannerImg }}');
        background-size: cover;
        background-position: center;
        border-bottom: 4px solid var(--accent-alt);
      "
    >
      <div class="page-container">
        <div class="text-center animate-hidden">
          <div class="section-pretitle" style="justify-content: center; margin-bottom: 1rem">
            <span style="color: var(--accent-alt); font-size: 0.9rem; text-transform: uppercase; letter-spacing: 1px;"
              >{{ $edu['edu_landing_hero_pretitle'] }}</span
            >
          </div>
          <h1 class="hero-heading" style="color: white; margin-bottom: 1rem">
            {{ $edu['edu_landing_hero_title'] }}
          </h1>
          <p class="cta-desc" style="max-width: 750px; margin: 1.5rem auto 0; font-weight: 300;">
            {{ $edu['edu_landing_hero_description'] }}
          </p>
        </div>
      </div>
    </section>

    <!-- TỔNG QUAN -->
    <section style="padding: 6rem 0; background-color: var(--bg-main)">
      <div class="page-container">
        <div class="hero-grid">
          <!-- Cột trái: Text -->
          <div class="hero-text animate-hidden">
            <div class="section-pretitle">
              <span style="color: var(--accent-alt-hover); background-color: #fff9e6; padding: 0.35rem 1rem; border-radius: var(--radius-full); font-size: 0.85rem; font-weight: 600; text-transform: uppercase;"
                >{{ $edu['edu_landing_overview_label'] }}</span
              >
            </div>
            <h2 class="about-heading" style="margin-top: 1.5rem">
              {{ $edu['edu_landing_overview_heading'] }}
            </h2>

            @foreach (EducationLandingPage::paragraphs($edu['edu_landing_overview_description']) as $paragraph)
              <p class="about-desc" @if ($loop->last) style="margin-bottom: 0" @endif>{{ $paragraph }}</p>
            @endforeach
          </div>

          <!-- Cột phải: Hình ảnh -->
          <div class="hero-image animate-hidden delay-100">
            <img
              src="{{ $overviewImg }}"
              alt="{{ $edu['edu_landing_overview_image_alt'] }}"
            />
          </div>
        </div>
      </div>
    </section>

    <!-- CÁC ƯU ĐIỂM NỔI BẬT (FEATURES GRID) -->
    <section style="padding: 6rem 0; background-color: var(--bg-white)">
      <div class="page-container">
        <div class="text-center animate-hidden" style="margin-bottom: 4rem">
          <h2 class="section-title">{{ $edu['edu_landing_features_heading'] }}</h2>
          <p class="about-desc" style="max-width: 800px; margin: 0 auto">
            {{ $edu['edu_landing_features_description'] }}
          </p>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 2.5rem;">
          @foreach ($features as $feature)
            <div
              class="timeline-step animate-hidden delay-{{ $loop->iteration * 100 }}"
              style="display: flex; flex-direction: column; align-items: flex-start;"
            >
              <div style="width: 56px; height: 56px; background: rgba(193, 18, 31, 0.1); border-radius: var(--radius-xl); display: flex; align-items: center; justify-content: center; color: var(--accent-main); margin-bottom: 1.5rem;">
                <svg
                  xmlns="http://www.w3.org/2000/svg"
                  width="28"
                  height="28"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="2"
                  stroke-linecap="round"
                  stroke-linejoin="round"
                >
                  {!! EducationLandingPage::iconSvg($feature['icon'] ?? null) !!}
                </svg>
              </div>
              <h3 style="font-size: 1.25rem; font-weight: 700; color: var(--text-primary); margin-bottom: 1rem;">
                {{ $feature['title'] ?? '' }}
              </h3>
              <p style="font-size: 0.95rem; color: var(--text-secondary); line-height: 1.6; margin: 0;">
                {{ $feature['body'] ?? '' }}
              </p>
            </div>
          @endforeach
        </div>
      </div>
    </section>

    <!-- CTA SECTION -->
    @include('partials.cta-section')
  </main>
@endsection

@push('scripts')
  <script src="{{ asset('js/animations.js') }}"></script>
@endpush
