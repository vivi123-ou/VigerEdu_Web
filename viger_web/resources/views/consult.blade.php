@extends('layouts.app')

@use('App\Support\ConsultLandingPage')

@php
  $c = ConsultLandingPage::all();
  $heroImg = ConsultLandingPage::imageUrl($c['consult_landing_hero_image'], ConsultLandingPage::DEFAULT_HERO_IMAGE);
  $reqImg = ConsultLandingPage::imageUrl($c['consult_landing_requirements_image'], ConsultLandingPage::DEFAULT_REQUIREMENTS_IMAGE);
@endphp

@section('title', $c['consult_landing_page_title'])

{{-- CSS riêng của trang (cần @stack('styles') trong layout) --}}
@push('styles')
  <style>
    /* Layout Elements */
    .consult-section {
      padding: 5rem 1.5rem;
    }
    .consult-section-bg {
      background-color: var(--bg-alt);
    }
    .consult-container {
      max-width: 80rem;
      margin: 0 auto;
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

    /* Steps Grid */
    .steps-grid {
      display: grid;
      grid-template-columns: 1fr;
      gap: 2rem;
    }
    @media (min-width: 768px) {
      .steps-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }
    @media (min-width: 1024px) {
      .steps-grid {
        grid-template-columns: repeat(4, 1fr);
      }
    }

    .step-card {
      background: var(--bg-white);
      border: 1px solid var(--border-light);
      border-radius: var(--radius-xl);
      padding: 2.5rem 2rem;
      text-align: center;
      transition: transform 0.3s ease, box-shadow 0.3s ease;
      position: relative;
      overflow: hidden;
    }
    .step-card:hover {
      transform: translateY(-10px);
      box-shadow: var(--shadow-xl);
    }
    .step-number {
      position: absolute;
      top: -15px;
      right: -15px;
      font-size: 6rem;
      font-weight: 900;
      color: rgba(193, 18, 31, 0.05); /* Viger Red with low opacity */
      line-height: 1;
      transition: color 0.3s ease;
    }
    .step-card:hover .step-number {
      color: rgba(193, 18, 31, 0.1);
    }
    .step-icon {
      width: 64px;
      height: 64px;
      background: rgba(193, 18, 31, 0.1);
      color: var(--accent-main);
      border-radius: var(--radius-full);
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 1.5rem;
      font-size: 1.5rem;
    }
    .step-icon svg {
      width: 32px;
      height: 32px;
    }
    .step-title {
      font-size: 1.25rem;
      font-weight: 700;
      color: var(--text-primary);
      margin-bottom: 1rem;
    }
    .step-desc {
      color: var(--text-secondary);
      font-size: 0.95rem;
      line-height: 1.6;
    }

    /* Requirements Section */
    .req-grid {
      display: grid;
      grid-template-columns: 1fr;
      gap: 3rem;
      align-items: center;
    }
    @media (min-width: 1024px) {
      .req-grid {
        grid-template-columns: 1fr 1fr;
      }
    }
    .req-img {
      border-radius: var(--radius-2xl);
      overflow: hidden;
      box-shadow: var(--shadow-lg);
    }
    .req-img img {
      width: 100%;
      height: auto;
      display: block;
    }
    .req-list {
      list-style: none;
      padding: 0;
      margin: 0;
      display: flex;
      flex-direction: column;
      gap: 1.5rem;
    }
    .req-item {
      display: flex;
      align-items: flex-start;
      gap: 1rem;
    }
    .req-icon {
      background: var(--text-primary);
      color: white;
      width: 28px;
      height: 28px;
      border-radius: var(--radius-full);
      display: flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
      margin-top: 4px;
    }
    .req-icon svg {
      width: 16px;
      height: 16px;
    }
    .req-text h4 {
      font-size: 1.1rem;
      font-weight: 700;
      color: var(--text-primary);
      margin-bottom: 0.25rem;
    }
    .req-text p {
      font-size: 0.95rem;
      color: var(--text-secondary);
      line-height: 1.5;
    }

    /* Form Section */
    .form-wrapper {
      background: var(--bg-white);
      border: 1px solid var(--border-light);
      border-radius: var(--radius-2xl);
      padding: 3rem;
      box-shadow: var(--shadow-lg);
      max-width: 800px;
      margin: 0 auto;
    }
    .form-grid {
      display: grid;
      grid-template-columns: 1fr;
      gap: 1.5rem;
    }
    @media (min-width: 768px) {
      .form-grid {
        grid-template-columns: 1fr 1fr;
      }
    }
    .form-group {
      display: flex;
      flex-direction: column;
      gap: 0.5rem;
    }
    .form-group.full-width {
      grid-column: 1 / -1;
    }
    .form-label {
      font-weight: 600;
      font-size: 0.9rem;
      color: var(--text-primary);
    }
    .form-input {
      padding: 0.8rem 1rem;
      border: 1px solid var(--border-color);
      border-radius: var(--radius-md);
      font-family: inherit;
      font-size: 1rem;
      transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }
    .form-input:focus {
      outline: none;
      border-color: var(--accent-main);
      box-shadow: 0 0 0 3px rgba(193, 18, 31, 0.1);
    }
    textarea.form-input {
      min-height: 120px;
      resize: vertical;
    }
    .submit-btn {
      background: var(--accent-main);
      color: white;
      border: none;
      padding: 1rem 2rem;
      font-size: 1.1rem;
      font-weight: 700;
      border-radius: var(--radius-md);
      cursor: pointer;
      transition: background 0.3s ease, transform 0.2s ease;
      width: 100%;
      display: flex;
      justify-content: center;
      align-items: center;
      gap: 0.5rem;
    }
    .submit-btn:hover {
      background: var(--accent-main-hover);
      transform: translateY(-2px);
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
            <span style="color: var(--accent-alt); font-size: 0.9rem; text-transform: uppercase; letter-spacing: 1px;"
              >{{ $c['consult_landing_hero_pretitle'] }}</span
            >
          </div>
          <h1 class="hero-heading" style="color: white; margin-bottom: 1rem">
            {{ $c['consult_landing_hero_title'] }}
          </h1>
          <p class="cta-desc" style="max-width: 750px; margin: 1.5rem auto 2.5rem; font-weight: 300;">
            {{ $c['consult_landing_hero_description'] }}
          </p>
        </div>
      </div>
    </section>

    <!-- QUY TRÌNH 4 BƯỚC -->
    <section class="consult-section">
      <div class="consult-container">
        <div class="section-heading-center animate-hidden">
          <h2>{{ $c['consult_landing_steps_heading'] }}</h2>
          <p>
            {{ $c['consult_landing_steps_description'] }}
          </p>
        </div>

        <div class="steps-grid">
          @foreach ($c['consult_landing_steps'] as $step)
            <div class="step-card animate-hidden delay-{{ $loop->iteration * 100 }}">
              <div class="step-number">{{ $loop->iteration }}</div>
              <div class="step-icon">
                <svg
                  xmlns="http://www.w3.org/2000/svg"
                  fill="none"
                  viewBox="0 0 24 24"
                  stroke="currentColor"
                  stroke-width="2"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    d="{{ ConsultLandingPage::iconPath($step['icon'] ?? null) }}"
                  />
                </svg>
              </div>
              <h3 class="step-title">{{ $step['title'] }}</h3>
              <p class="step-desc">{{ $step['body'] }}</p>
            </div>
          @endforeach
        </div>
      </div>
    </section>

    <!-- ĐIỀU KIỆN CƠ BẢN -->
    <section class="consult-section consult-section-bg">
      <div class="consult-container req-grid">
        <div class="req-img animate-hidden delay-100">
          <img
            src="{{ $reqImg }}"
            alt="{{ $c['consult_landing_requirements_image_alt'] }}"
          />
        </div>
        <div class="req-content animate-hidden delay-300">
          <h2 style="font-size: 2rem; color: var(--text-primary); font-weight: 800; margin-bottom: 2rem;">
            {{ $c['consult_landing_requirements_heading'] }}
          </h2>
          <ul class="req-list">
            @foreach ($c['consult_landing_requirements'] as $req)
              <li class="req-item">
                <div class="req-icon">
                  <svg
                    xmlns="http://www.w3.org/2000/svg"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    stroke-width="3"
                  >
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                  </svg>
                </div>
                <div class="req-text">
                  <h4>{{ $req['title'] }}</h4>
                  <p>{{ $req['body'] }}</p>
                </div>
              </li>
            @endforeach
          </ul>
        </div>
      </div>
    </section>
  </main>
@endsection

@push('scripts')
  <script src="{{ asset('js/animations.js') }}"></script>
@endpush