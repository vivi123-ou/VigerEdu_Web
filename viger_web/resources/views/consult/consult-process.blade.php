@extends('layouts.app')

@section('title', __('consult.process_page_title'))

@use('App\Support\ConsultProcessPage')

@php
  $content = ConsultProcessPage::all();
  $heroImg = ConsultProcessPage::imageUrl($content['consult_process_hero_image'], ConsultProcessPage::DEFAULT_HERO_IMAGE);
  $intake = $content['consult_process_intake'][0] ?? null;
  $pathways = $content['consult_process_pathways'] ?? [];
  $steps = $content['consult_process_steps'] ?? [];
  $heroLinks = $content['consult_process_hero_links'] ?? [];
  $pathwayMax = collect($pathways)->map(fn ($p) => count($p['steps'] ?? []))->max() ?? 0;
  $stepNo = fn (int $n) => sprintf('%02d', $n);
  $linkUrl = fn (?string $url) => str_starts_with((string) $url, '/') ? localized_url($url) : $url;
  $services = $content['consult_process_services'] ?? [];
@endphp

@push('styles')
  <style>
    /* Quy trình 09 bước */
    .step-list { list-style: none; padding: 0; margin: 0; }
    .step-list li { position: relative; padding-left: 1.4rem; font-size: 0.875rem; color: var(--text-secondary); margin-bottom: 0.35rem; }
    .step-list li::before { content: '✓'; position: absolute; left: 0; color: var(--accent-alt); font-weight: 700; }
    .step-link { display: inline-block; margin-top: 0.75rem; font-size: 0.85rem; font-weight: 600; color: var(--accent-main); }
    .step-link:hover { text-decoration: underline; }
    .timeline-step .circle-step { flex-shrink: 0; }
    .step-head { display: flex; align-items: center; gap: 1rem; margin-bottom: 1rem; }
    .step-head .circle-step, .step-head .step-title { margin: 0; }
    .pathway-grid { display: grid; grid-template-columns: 1fr; gap: 2rem; margin-top: 2rem; }
    @media (min-width: 1024px) { .pathway-grid { grid-template-columns: repeat(2, 1fr); } }
    .pathway-col { display: flex; flex-direction: column; gap: 1.25rem; }
    .pathway-head { background: var(--text-primary); color: #fff; border-radius: var(--radius-xl); padding: 1.5rem; text-align: center; }
    .pathway-head h3 { color: #fff; font-size: 1.25rem; margin: 0 0 0.25rem; text-transform: uppercase; }
    .pathway-head .pathway-sub { color: var(--accent-alt); font-weight: 600; font-size: 0.9rem; margin: 0 0 0.75rem; }
    .pathway-head p { margin: 0; font-size: 0.9rem; opacity: 0.9; }
    .pathway-head .pathway-slogan { display: inline-block; margin-top: 0.75rem; background: var(--accent-alt); color: var(--text-primary); padding: 0.3rem 1rem; border-radius: var(--radius-full); font-weight: 700; font-size: 0.85rem; opacity: 1; }
    .timeline-grid.final-steps { margin-top: 2rem; }
    .hero-links { display: flex; flex-wrap: wrap; gap: 0.75rem; justify-content: center; }
    /* Layout Elements */
    .consult-section {
      padding: 6rem 1.5rem;
    }
    .consult-section-bg {
      background-color: var(--bg-alt);
    }

    /* Headers */
    .section-heading-center {
      text-align: center;
      margin-bottom: 3.5rem;
    }
    .section-heading-center h2 {
      font-size: 2.25rem;
      color: var(--text-primary);
      font-weight: 800;
      margin-bottom: 1rem;
    }
    .section-heading-center p {
      color: var(--text-secondary);
      font-size: 1.1rem;
      max-width: 600px;
      margin: 0 auto;
    }

    /* Services Grid (Dịch vụ tư vấn) */
    .services-grid {
      display: grid;
      grid-template-columns: 1fr;
      gap: 2rem;
    }
    @media (min-width: 768px) {
      .services-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }
    @media (min-width: 1024px) {
      .services-grid {
        grid-template-columns: repeat(4, 1fr);
      }
    }

    .service-card {
      background: var(--bg-white);
      border: 1px solid var(--border-light);
      border-radius: var(--radius-xl);
      padding: 2.5rem 2rem;
      text-align: center;
      transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    .service-card:hover {
      transform: translateY(-10px);
      box-shadow: var(--shadow-xl);
    }

    .service-icon {
      width: 64px;
      height: 64px;
      background: rgba(193, 18, 31, 0.1);
      color: var(--accent-main);
      border-radius: var(--radius-full);
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 1.5rem;
    }
    .service-icon svg {
      width: 32px;
      height: 32px;
    }
    .service-title {
      font-size: 1.25rem;
      font-weight: 700;
      color: var(--text-primary);
      margin-bottom: 1rem;
    }
    .service-desc {
      color: var(--text-secondary);
      font-size: 0.95rem;
      line-height: 1.6;
    }
  </style>
@endpush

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
          linear-gradient(135deg, rgba(20, 20, 20, 0.9) 0%, rgba(66, 180, 146, 0.8) 100%),
          url('{{ $heroImg }}');
        background-size: cover;
        background-position: center;
        border-bottom: 4px solid var(--accent-alt);
      "
    >
      <div class="page-container">
        <div class="text-center animate-hidden">
          <div class="section-pretitle" style="justify-content: center; margin-bottom: 1rem">
            <span style="color: var(--accent-alt); font-size: 0.9rem; text-transform: uppercase; letter-spacing: 1px;">{{ $content['consult_process_hero_pretitle'] }}</span>
          </div>
          <h1 class="hero-heading" style="color: white; margin-bottom: 1rem">
            {{ $content['consult_process_hero_title'] }}
          </h1>
          <p class="cta-desc" style="max-width: 750px; margin: 1.5rem auto 2.5rem; font-weight: 300;">
            {{ $content['consult_process_hero_description'] }}
          </p>
          @if (count($heroLinks))
            <div class="hero-links">
              @foreach ($heroLinks as $link)
                <a class="cta-pill" href="{{ $linkUrl($link['url'] ?? '') }}" @if (! str_starts_with((string) ($link['url'] ?? ''), '/')) target="_blank" rel="noopener" @endif>{{ $link['label'] ?? '' }}</a>
              @endforeach
            </div>
          @endif
        </div>
      </div>
    </section>

    <!-- QUY TRÌNH DU HỌC -->
    <section class="process-section">
      <div class="page-container">
        <!-- Tiêu đề -->
        <div class="text-center animate-hidden">
          <div class="section-pretitle" style="margin: 0 auto 1rem;">
            <span>{{ $content['consult_process_steps_pretitle'] }}</span>
          </div>
          <h2 class="section-title">{{ $content['consult_process_steps_title'] }}</h2>
        </div>

        <div class="timeline-wrap">
          <!-- Bước 01 -->
          @if ($intake)
            <div class="timeline-step animate-hidden">
              <div class="step-head">
                <div class="circle-step">01</div>
                <h3 class="step-title">{{ $intake['title'] ?? '' }}</h3>
              </div>
              @include('consult.partials.process-step-body', ['step' => $intake])
            </div>
          @endif

          <!-- Hai lộ trình: bước 02–06 -->
          <div class="pathway-grid">
            @foreach ($pathways as $pathway)
              <div class="pathway-col">
                <div class="pathway-head animate-hidden">
                  <h3>{{ $pathway['title'] ?? '' }}</h3>
                  @if (filled($pathway['subtitle'] ?? null))
                    <p class="pathway-sub">{{ $pathway['subtitle'] }}</p>
                  @endif
                  <p>{{ $pathway['audience'] ?? '' }}</p>
                  @if (filled($pathway['slogan'] ?? null))
                    <p class="pathway-slogan">{{ $pathway['slogan'] }}</p>
                  @endif
                </div>
                @foreach ($pathway['steps'] ?? [] as $step)
                  <div class="timeline-step animate-hidden">
                    <div class="step-head">
                      <div class="circle-step">{{ $stepNo($loop->iteration + 1) }}</div>
                      <h4 class="step-title">{{ $step['title'] ?? '' }}</h4>
                    </div>
                    @include('consult.partials.process-step-body', ['step' => $step])
                  </div>
                @endforeach
              </div>
            @endforeach
          </div>

          <!-- Bước chung 07–09 -->
          <div class="timeline-grid final-steps">
            @foreach ($steps as $step)
              <div class="timeline-step animate-hidden delay-{{ $loop->iteration * 100 }}">
                <div class="step-head">
                  <div class="circle-step">{{ $stepNo($loop->iteration + 1 + $pathwayMax) }}</div>
                  <h4 class="step-title">{{ $step['title'] ?? '' }}</h4>
                </div>
                @include('consult.partials.process-step-body', ['step' => $step])
              </div>
            @endforeach
          </div>
        </div>
      </div>
    </section>

    <!-- DỊCH VỤ TƯ VẤN - TOÀN DIỆN CHO DU HỌC SINH -->
    <section class="consult-section consult-section-bg">
      <div class="page-container">
        <div class="section-heading-center animate-hidden">
          <div class="section-pretitle" style="justify-content: center; margin-bottom: 1rem;">
            <span>{{ $content['consult_process_services_pretitle'] }}</span>
          </div>
          <h2>{{ $content['consult_process_services_title'] }}</h2>
          <p>{{ $content['consult_process_services_description'] }}</p>
        </div>

        <div class="services-grid">
          @foreach ($services as $service)
            <div class="service-card animate-hidden delay-{{ $loop->iteration * 100 }}">
              <div class="service-icon">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="{{ ConsultProcessPage::iconPath($service['icon'] ?? null) }}" />
                </svg>
              </div>
              <h3 class="service-title">{{ $service['title'] ?? '' }}</h3>
              <p class="service-desc">{{ $service['body'] ?? '' }}</p>
            </div>
          @endforeach
        </div>
      </div>
    </section>

    <!-- ĐĂNG KÝ TƯ VẤN (CTA SECTION) -->
    @include('partials.cta-section')
  </main>
@endsection

@push('scripts')
  <script src="{{ asset('js/animations.js') }}"></script>
@endpush