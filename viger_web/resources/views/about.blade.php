@extends('layouts.app')

@section('title', __('messages.about_us'))

@use('App\Support\AboutPage')

@php
  $about = AboutPage::all();
  $heroImg = AboutPage::imageUrl($about['about_hero_image'], AboutPage::DEFAULT_HERO_IMAGE);
  $introImg = AboutPage::imageUrl($about['about_intro_image'], AboutPage::DEFAULT_INTRO_IMAGE);
  $historyImg = AboutPage::imageUrl($about['about_history_image'], AboutPage::DEFAULT_HISTORY_IMAGE);
  $accordionItems = $about['about_values_items'] ?? [];
  $certificates = array_values(array_filter(array_map(
    fn ($c) => is_array($c) && ($src = AboutPage::imageUrl($c['image'] ?? null)) ? ['src' => $src, 'title' => (string) ($c['title'] ?? '')] : null,
    (array) ($about['about_cert_items'] ?? []),
  )));
  $teamMembers = array_values(array_filter((array) ($about['about_team_members'] ?? []), fn ($m) => is_array($m) && filled($m['name'] ?? null)));
@endphp

@section('content')
  <main class="main-content">
    <!-- PAGE HEADER SECTION -->
    <section class="cta-section animate-hidden" style="margin: 0; border-radius: 0; padding: 10rem 0 6rem; background-image: linear-gradient(rgba(18, 38, 63, 0.8), rgba(18, 38, 63, 0.9)), url('{{ $heroImg }}'); background-size: cover; background-position: center; border-bottom: 4px solid var(--accent-main);">
      <div class="page-container">
        <div class="text-center animate-hidden">
          <div class="section-pretitle" style="justify-content: center; margin-bottom: 1rem;">
            <span style="color: var(--accent-alt); font-size: 0.9rem; text-transform: uppercase; letter-spacing: 1px;">{{ $about['about_hero_pretitle'] }}</span>
          </div>
          <h1 class="hero-heading" style="color: white;">{{ $about['about_hero_title'] }}</h1>
          <p class="cta-desc" style="max-width: 700px; margin: 1.5rem auto 0; font-weight: 300;">
            {{ $about['about_hero_description'] }}
          </p>
        </div>
      </div>
    </section>

    <!-- GIỚI THIỆU LỘ TRÌNH -->
    <section class="about-section">
      <div class="page-container">
        <div class="hero-grid">
          <!-- Cột trái: Hình ảnh -->
          <div class="hero-image animate-hidden">
            <img
              src="{{ $introImg }}"
              alt="{{ $about['about_intro_heading'] }}"
            />
          </div>

          <!-- Cột phải: Text -->
          <div class="hero-text animate-hidden delay-100">
            <div class="section-pretitle">
              <span style="color: var(--accent-alt-hover); background-color: #fff9e6; padding: 0.35rem 1rem; border-radius: var(--radius-full); font-size: 0.85rem; font-weight: 600; text-transform: uppercase;">{{ $about['about_intro_label'] }}</span>
            </div>
            <h2 class="about-heading" style="margin-top: 1.5rem;">
              {{ $about['about_intro_heading'] }}
            </h2>

            <div style="background: var(--bg-white); padding: 2rem; border-radius: var(--radius-xl); box-shadow: var(--shadow-md); margin-bottom: 1.5rem; border-left: 4px solid var(--accent-main);">
              <p class="about-desc" style="margin-bottom: 0;">
                {!! AboutPage::highlight($about['about_intro_highlight'], 'var(--accent-main); font-weight: 700') !!}
              </p>
            </div>

            @foreach (AboutPage::paragraphs($about['about_intro_description']) as $paragraph)
              <p class="about-desc">{{ $paragraph }}</p>
            @endforeach
          </div>
        </div>
      </div>
    </section>

    <!-- NÂNG BƯỚC HỌC VIÊN SECTION (ACCORDION) -->
    <section style="padding: 8rem 0; background-color: var(--border-light);">
      <div class="page-container">
        <div class="hero-grid">
          <!-- Cột trái: Tiêu đề và giới thiệu -->
          <div class="hero-text animate-hidden">
            <div style="width: 50px; height: 4px; background: var(--accent-main); margin-bottom: 1.5rem; border-radius: 2px;"></div>
            <h2 class="about-heading" style="font-size: clamp(2rem, 3vw, 2.8rem);">
              {!! nl2br(e($about['about_values_heading']), false) !!}
            </h2>
            <p class="about-desc">{{ $about['about_values_description'] }}</p>
          </div>

          <!-- Cột phải: Accordion -->
          <div class="animate-hidden delay-100" id="customAccordion">
            @foreach ($accordionItems as $item)
              <div class="acc-item" style="background: var(--bg-white); border-radius: var(--radius-xl); margin-bottom: 1.25rem; box-shadow: var(--shadow-sm); border: 1px solid var(--border-color); overflow: hidden;">
                <button class="acc-header" style="width: 100%; text-align: left; background: none; border: none; padding: 1.5rem 2rem; display: flex; justify-content: space-between; align-items: center; cursor: pointer; font-size: 1.05rem; font-weight: 600; color: var(--text-primary); font-family: inherit;">
                  <span style="padding-right: 1rem;">{{ $item['title'] ?? '' }}</span>
                  <span class="acc-icon" style="font-size: 1.8rem; font-weight: 300; transition: transform 0.3s ease; color: var(--text-muted);">+</span>
                </button>
                <div class="acc-content" style="max-height: 0; padding: 0 2rem; opacity: 0; overflow: hidden; transition: all 0.4s ease;">
                  <p class="about-desc" style="margin: 0; padding-bottom: 1.5rem;">
                    {{ $item['body'] ?? '' }}
                  </p>
                </div>
              </div>
            @endforeach
          </div>
        </div>
      </div>
    </section>

    <!-- HÀNH TRÌNH TƯ VẤN SECTION -->
    <section class="about-section">
      <div class="page-container">
        <div class="hero-grid">
          <!-- Cột trái: Text -->
          <div class="hero-text animate-hidden">
            <div class="section-pretitle">
              <span style="color: var(--accent-alt-hover); background-color: #fff9e6; padding: 0.35rem 1rem; border-radius: var(--radius-full); font-size: 0.85rem; font-weight: 600; text-transform: uppercase;">{{ $about['about_history_label'] }}</span>
            </div>
            <h2 class="about-heading" style="margin-top: 1.5rem;">
              {{ $about['about_history_heading'] }}
            </h2>

            @foreach (AboutPage::paragraphs($about['about_history_description']) as $paragraph)
              <p class="about-desc">{{ $paragraph }}</p>
            @endforeach
          </div>

          <!-- Cột phải: Hình ảnh -->
          <div class="hero-image animate-hidden delay-100">
            <img
              src="{{ $historyImg }}"
              alt="{{ $about['about_history_heading'] }}"
            />
          </div>
        </div>
      </div>
    </section>

    <!-- CHỨNG NHẬN ĐỦ ĐIỀU KIỆN: băng chuyền, giấy giữa nổi bật, hai bên mờ nghiêng -->
    @if (count($certificates))
      <section class="cert-section" data-cert-carousel>
        <div class="cert-glow" aria-hidden="true"></div>
        <div class="page-container cert-inner">
          <div class="cert-head animate-hidden">
            <div class="section-pretitle">
              <span style="color: var(--accent-alt-hover); background-color: #fff9e6; padding: 0.35rem 1rem; border-radius: var(--radius-full); font-size: 0.85rem; font-weight: 600; text-transform: uppercase;">{{ $about['about_cert_label'] }}</span>
            </div>
            <h2 class="cert-heading">{{ $about['about_cert_heading'] }}</h2>
          </div>

          <div class="cert-stage-wrap animate-hidden delay-100">
            @if (count($certificates) > 1)
              <button type="button" class="cert-nav" data-cert-prev aria-label="{{ __('messages.previous') }}">&#8592;</button>
            @endif

            <div class="cert-stage" aria-roledescription="carousel" aria-label="{{ $about['about_cert_heading'] }}">
              @foreach ($certificates as $i => $cert)
                <figure class="cert-card {{ $i === 0 ? 'is-current' : '' }}" data-cert-index="{{ $i }}" aria-hidden="{{ $i === 0 ? 'false' : 'true' }}">
                  <a href="{{ $cert['src'] }}" target="_blank" rel="noopener" tabindex="{{ $i === 0 ? '0' : '-1' }}">
                    <img src="{{ $cert['src'] }}" alt="{{ $cert['title'] ?: $about['about_cert_heading'] }}" loading="lazy" />
                  </a>
                  @if (filled($cert['title']))
                    <figcaption>{{ $cert['title'] }}</figcaption>
                  @endif
                </figure>
              @endforeach
            </div>

            @if (count($certificates) > 1)
              <button type="button" class="cert-nav" data-cert-next aria-label="{{ __('messages.next') }}">&#8594;</button>
            @endif
          </div>
        </div>
      </section>
    @endif

    <!-- ĐỘI NGŨ CHUYÊN GIA: bấm ảnh tròn => thông tin hiện bên dưới -->
    @if (count($teamMembers))
      <section class="team-section">
        <div class="page-container">
          <div class="team-head animate-hidden">
            <div class="section-pretitle" style="justify-content: center;">
              <span style="color: var(--accent-alt-hover); background-color: #fff9e6; padding: 0.35rem 1rem; border-radius: var(--radius-full); font-size: 0.85rem; font-weight: 600; text-transform: uppercase;">{{ $about['about_team_label'] }}</span>
            </div>
            <h2 class="about-heading" style="margin-top: 1.5rem;">{{ $about['about_team_heading'] }}</h2>
            @if (filled($about['about_team_description']))
              <p class="about-desc">{{ $about['about_team_description'] }}</p>
            @endif
          </div>

          <div class="team-avatars animate-hidden delay-100" aria-label="{{ $about['about_team_heading'] }}">
            @foreach ($teamMembers as $i => $member)
              <button
                type="button"
                class="team-avatar"
                id="team-tab-{{ $i }}"
                aria-controls="team-panel-{{ $i }}"
                aria-expanded="false"
                data-team-index="{{ $i }}"
              >
                <span class="team-photo">
                  @if ($src = AboutPage::imageUrl($member['avatar'] ?? null))
                    <img src="{{ $src }}" alt="{{ $member['name'] }}" loading="lazy" />
                  @else
                    <span class="team-initials" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim(\Illuminate\Support\Str::afterLast(trim($member['name']), ' ')), 0, 1)) }}</span>
                  @endif
                </span>
                <span class="team-name">{{ $member['name'] }}</span>
                @if (filled($member['role'] ?? null))
                  <span class="team-role">{{ $member['role'] }}</span>
                @endif
              </button>
            @endforeach
          </div>

          @foreach ($teamMembers as $i => $member)
            <div class="team-panel" role="region" id="team-panel-{{ $i }}" aria-labelledby="team-tab-{{ $i }}" hidden>
              <h3>{{ $member['name'] }}</h3>
              @if (filled($member['role'] ?? null))
                <p class="team-panel-role">{{ $member['role'] }}</p>
              @endif
              @foreach (AboutPage::paragraphs($member['bio'] ?? '') as $paragraph)
                <p class="about-desc">{{ $paragraph }}</p>
              @endforeach
            </div>
          @endforeach
        </div>
      </section>
    @endif

    <!-- CTA SECTION -->
    @include('partials.cta-section')
  </main>
@endsection

@push('styles')
  <style>
    .cert-section { position: relative; overflow: hidden; padding: 5rem 0; background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #18181b 100%); }
    .cert-glow { position: absolute; top: 0; right: 25%; width: 20rem; height: 20rem; border-radius: 50%; background: rgba(255, 183, 3, .10); filter: blur(64px); pointer-events: none; }
    .cert-inner { position: relative; z-index: 1; display: flex; flex-direction: column; gap: 2.5rem; }
    .cert-heading { margin: 1.5rem 0 0; color: #fff; font-weight: 800; font-size: clamp(2rem, 3.4vw, 3rem); line-height: 1.15; text-transform: uppercase; letter-spacing: .02em; }
    .cert-stage-wrap { display: flex; align-items: center; justify-content: space-between; gap: clamp(1rem, 4vw, 3rem); min-height: 400px; }
    .cert-nav { flex-shrink: 0; z-index: 30; width: 3.5rem; height: 3.5rem; border-radius: 50%; border: none; background: rgba(255, 255, 255, .1); box-shadow: 0 0 0 1px rgba(255, 255, 255, .2), var(--shadow-lg, 0 10px 15px rgba(0,0,0,.2)); color: #fff; font-size: 1.6rem; font-weight: 300; cursor: pointer; user-select: none; transition: background .3s, color .3s; }
    .cert-nav:hover, .cert-nav:focus-visible { background: var(--accent-alt); color: #0f172a; outline: none; }
    .cert-stage { position: relative; flex: 1; max-width: 800px; height: 480px; margin: 0 auto; display: flex; align-items: center; justify-content: center; }
    .cert-card { position: absolute; margin: 0; width: 310px; aspect-ratio: 1 / 1.414; background: #fff; padding: 1rem; border-radius: 16px; border: 1px solid rgba(226, 232, 240, .4); overflow: hidden; display: flex; flex-direction: column; opacity: 0; transform: scale(.75); pointer-events: none; z-index: 0; transition: all .5s ease-out; }
    .cert-card a { flex: 1; min-height: 0; display: block; border-radius: 8px; overflow: hidden; border: 2px solid rgba(217, 119, 6, .2); background: #fafaf9; }
    .cert-card img { width: 100%; height: 100%; object-fit: contain; display: block; }
    .cert-card figcaption { margin-top: .6rem; text-align: center; font-size: .8rem; font-weight: 600; color: #334155; line-height: 1.35; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    .cert-card.is-current { width: 365px; opacity: 1; transform: none; z-index: 20; pointer-events: auto; box-shadow: 0 25px 60px rgba(0, 0, 0, .5); }
    .cert-card.is-prev { opacity: .4; transform: translateX(-50%) rotate(-4deg) scale(.85); z-index: 10; }
    .cert-card.is-next { opacity: .4; transform: translateX(50%) rotate(4deg) scale(.85); z-index: 10; }
    @media (max-width: 1024px) { .cert-card.is-prev { transform: translateX(-25%) rotate(-4deg) scale(.85); } .cert-card.is-next { transform: translateX(25%) rotate(4deg) scale(.85); } }
    @media (max-width: 768px) {
      .cert-stage { height: 360px; }
      .cert-card { width: 240px; padding: .75rem; }
      .cert-card.is-current { width: 280px; }
      .cert-nav { width: 3rem; height: 3rem; font-size: 1.4rem; }
    }
    @media (max-width: 480px) {
      .cert-stage-wrap { gap: .25rem; min-height: 0; }
      .cert-stage { height: 300px; }
      .cert-card { width: 170px; }
      .cert-card.is-current { width: 200px; }
      .cert-card.is-prev, .cert-card.is-next { opacity: .25; }
      .cert-nav { width: 2.5rem; height: 2.5rem; font-size: 1.2rem; }
    }
    @media (prefers-reduced-motion: reduce) { .cert-card { transition: none; } }

    .team-section { padding: 7rem 0; background: var(--bg-white); }
    .team-head { text-align: center; max-width: 720px; margin: 0 auto 3rem; }
    .team-avatars { display: flex; flex-wrap: wrap; justify-content: center; gap: 2rem 2.5rem; }
    .team-avatar { display: flex; flex-direction: column; align-items: center; gap: 0.35rem; width: 150px; background: none; border: none; padding: 0; cursor: pointer; font-family: inherit; color: var(--text-primary); }
    .team-photo { width: 130px; height: 130px; border-radius: 50%; overflow: hidden; display: grid; place-items: center; background: var(--border-light); border: 4px solid transparent; box-shadow: var(--shadow-md); transition: transform .3s, border-color .3s, box-shadow .3s; }
    .team-photo img { width: 100%; height: 100%; object-fit: cover; }
    .team-initials { font-size: 2.6rem; font-weight: 800; color: var(--accent-main); }
    .team-avatar:hover .team-photo { transform: translateY(-4px); box-shadow: var(--shadow-xl); }
    .team-avatar.is-active .team-photo { border-color: var(--accent-main); transform: scale(1.06); }
    .team-avatar:focus-visible { outline: none; }
    .team-avatar:focus-visible .team-photo { outline: 3px solid var(--accent-alt); outline-offset: 3px; }
    .team-name { margin-top: 0.6rem; font-weight: 700; font-size: 1rem; line-height: 1.3; text-align: center; }
    .team-avatar.is-active .team-name { color: var(--accent-main); }
    .team-role { font-size: 0.85rem; color: var(--text-secondary); text-align: center; line-height: 1.35; }
    .team-panel { max-width: 820px; margin: 3rem auto 0; background: var(--bg-alt, #f7f8fa); border-radius: var(--radius-xl); border-top: 4px solid var(--accent-main); box-shadow: var(--shadow-md); padding: 2.25rem 2.5rem; animation: teamFade .35s ease; }
    .team-panel h3 { font-size: 1.5rem; font-weight: 800; color: var(--text-primary); margin: 0 0 0.25rem; }
    .team-panel-role { color: var(--accent-main); font-weight: 600; margin-bottom: 1.25rem; }
    .team-panel .about-desc:last-child { margin-bottom: 0; }
    @keyframes teamFade { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: none; } }
    @media (max-width: 640px) {
      .team-avatars { gap: 1.5rem 1rem; }
      .team-avatar { width: 120px; }
      .team-photo { width: 100px; height: 100px; }
      .team-panel { padding: 1.75rem 1.5rem; }
    }
    @media (prefers-reduced-motion: reduce) { .team-photo, .team-panel { transition: none; animation: none; } }
  </style>
@endpush

@push('scripts')
  <script src="{{ asset('js/animations.js') }}"></script>

  {{-- Chứng nhận: nút trái/phải (và phím mũi tên) đổi giấy ở giữa --}}
  <script>
    (function (init) {
      if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", init);
      else init();
    })(function () {
      document.querySelectorAll("[data-cert-carousel]").forEach(function (root) {
        const cards = Array.from(root.querySelectorAll(".cert-card"));
        const n = cards.length;
        let current = 0;

        function render() {
          cards.forEach(function (card, i) {
            const isCurrent = i === current;
            card.classList.toggle("is-current", isCurrent);
            card.classList.toggle("is-prev", n > 1 && i === (current - 1 + n) % n && !isCurrent);
            card.classList.toggle("is-next", n > 2 && i === (current + 1) % n && !isCurrent);
            card.setAttribute("aria-hidden", isCurrent ? "false" : "true");
            const link = card.querySelector("a");
            if (link) link.tabIndex = isCurrent ? 0 : -1;
          });
        }
        function go(step) { current = (current + step + n) % n; render(); }

        const prev = root.querySelector("[data-cert-prev]");
        const next = root.querySelector("[data-cert-next]");
        if (prev) prev.addEventListener("click", function () { go(-1); });
        if (next) next.addEventListener("click", function () { go(1); });
        root.addEventListener("keydown", function (e) {
          if (n < 2) return;
          if (e.key === "ArrowLeft") { e.preventDefault(); go(-1); }
          if (e.key === "ArrowRight") { e.preventDefault(); go(1); }
        });
        render();
      });
    });
  </script>

  {{-- Đội ngũ chuyên gia: bấm ảnh => hiện thông tin người đó bên dưới --}}
  <script>
    (function (init) {
      // Chạy cả khi script được nạp sau khi trang đã tải xong (vd. Cloudflare Rocket Loader dời script)
      if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", init);
      else init();
    })(function () {
      const tabs = Array.from(document.querySelectorAll(".team-avatar"));
      if (!tabs.length) return;

      // Mới vào trang: ẩn hết. Bấm ảnh => hiện thông tin người đó; bấm lại ảnh đang mở => đóng.
      function show(tab) {
        tabs.forEach(function (t) {
          const on = t === tab;
          t.classList.toggle("is-active", on);
          t.setAttribute("aria-expanded", on ? "true" : "false");
          document.getElementById(t.getAttribute("aria-controls")).hidden = !on;
        });
      }

      tabs.forEach(function (tab) {
        tab.addEventListener("click", function () {
          const opening = !tab.classList.contains("is-active");
          show(opening ? tab : null);
          if (!opening) return;
          const panel = document.getElementById(tab.getAttribute("aria-controls"));
          if (panel.getBoundingClientRect().bottom > window.innerHeight) {
            panel.scrollIntoView({ behavior: "smooth", block: "nearest" });
          }
        });
      });
    });
  </script>

  {{-- Script điều khiển Accordion --}}
  <script>
    (function (init) {
      if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", init);
      else init();
    })(function () {
      const headers = document.querySelectorAll(".acc-header");

      headers.forEach((header) => {
        header.addEventListener("click", function () {
          const currentItem = this.parentElement;
          const isActive = currentItem.classList.contains("active");

          // Đóng tất cả các mục khác
          document.querySelectorAll(".acc-item").forEach((item) => {
            item.classList.remove("active");
            const btn = item.querySelector(".acc-header");
            btn.style.color = "var(--text-primary)";
            const icon = item.querySelector(".acc-icon");
            icon.textContent = "+";
            icon.style.transform = "rotate(0deg)";
            icon.style.color = "var(--text-muted)";

            const content = item.querySelector(".acc-content");
            content.style.maxHeight = "0";
            content.style.opacity = "0";
          });

          // Mở mục được click
          if (!isActive) {
            currentItem.classList.add("active");
            this.style.color = "var(--accent-main)";

            const icon = this.querySelector(".acc-icon");
            icon.textContent = "−";
            icon.style.transform = "rotate(180deg)";
            icon.style.color = "var(--accent-main)";

            const content = currentItem.querySelector(".acc-content");
            content.style.maxHeight = content.scrollHeight + 40 + "px";
            content.style.opacity = "1";
          }
        });
      });
    });
  </script>
@endpush
