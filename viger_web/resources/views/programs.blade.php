@extends('layouts.app')

{{-- Trang tĩnh Chương trình học. Nội dung quản trị ở Nội dung Website › Trang tĩnh › Chương trình học (App\Support\StudyProgramsPage) --}}
@use('App\Support\StudyProgramsPage')

@php
  $c = StudyProgramsPage::all();
  $img = fn (string $key) => StudyProgramsPage::imageUrl($c[$key] ?? null, StudyProgramsPage::DEFAULT_IMAGES[$key]);
  $ext = fn (?string $url) => ! str_starts_with((string) $url, '/');
@endphp

@section('title', __('messages.programs'))

@push('styles')
  <style>
    .sp-icon { width: 58px; height: 58px; border-radius: var(--radius-full); background: rgba(193, 18, 31, 0.08); color: var(--accent-main); display: grid; place-items: center; margin: 0 auto 1rem; flex-shrink: 0; }
    .sp-icon svg { width: 30px; height: 30px; }
    .sp-section { padding: 5rem 1.5rem; }
    .sp-head { text-align: center; max-width: 720px; margin: 0 auto 3rem; }
    .sp-head h2 { font-size: 2.1rem; font-weight: 800; color: var(--text-primary); margin-bottom: 0.75rem; }
    .sp-head p { color: var(--text-secondary); font-size: 1.05rem; }


    .sp-btn { display: inline-block; align-self: flex-start; background: var(--accent-main); color: #fff; font-weight: 700; padding: 0.85rem 1.6rem; border-radius: 0.6rem; transition: transform .2s, box-shadow .2s; }
    .sp-btn:hover { transform: translateY(-2px); box-shadow: var(--shadow-xl); }

    .sp-tiles { display: grid; grid-template-columns: 1fr; gap: 1.25rem; }
    @media (min-width: 640px) { .sp-tiles { grid-template-columns: repeat(2, 1fr); } }
    @media (min-width: 1100px) { .sp-tiles { grid-template-columns: repeat(5, 1fr); } }
    .sp-tile { position: relative; display: flex; flex-direction: column; min-width: 0; background: var(--bg-white); border: 1px solid var(--border-light); border-radius: var(--radius-xl); padding: 1.5rem 1.1rem; box-shadow: 0 4px 14px rgba(16, 44, 76, .05); transition: transform .3s, box-shadow .3s; }
    .sp-tile:hover { transform: translateY(-6px); box-shadow: var(--shadow-xl); }
    .sp-num { position: absolute; top: 0.9rem; left: 1rem; font-size: 0.75rem; font-weight: 800; color: var(--text-secondary); }
    .sp-tile img { width: 100%; aspect-ratio: 1.7; object-fit: cover; border-radius: 0.5rem; margin-bottom: 1rem; }
    .sp-tile h3 { font-size: 1.15rem; font-weight: 700; color: var(--text-primary); line-height: 1.3; margin-bottom: 0.25rem; overflow-wrap: break-word; }
    .sp-tile small { display: block; color: var(--text-secondary); font-size: 0.8rem; margin-bottom: 0.75rem; }
    .sp-tile p { color: var(--text-secondary); font-size: 0.92rem; margin-bottom: 1rem; }
    .sp-link { margin-top: auto; font-weight: 700; color: var(--accent-main); }
    .sp-link:hover { text-decoration: underline; }

    .sp-compare { display: grid; grid-template-columns: 1fr; gap: 2rem; background: var(--bg-alt); border-radius: var(--radius-xl); padding: 2.5rem 2rem; }
    .sp-compare h2 { font-size: 2rem; font-weight: 800; color: var(--text-primary); margin-bottom: 0.75rem; }
    .sp-compare p { color: var(--text-secondary); margin-bottom: 1.5rem; }
    .sp-criteria { display: grid; grid-template-columns: repeat(2, 1fr); gap: 0.75rem; align-content: center; }
    .sp-criteria span { background: var(--bg-white); border-radius: 0.6rem; padding: 0.85rem; text-align: center; font-weight: 600; color: var(--text-primary); }
    @media (min-width: 900px) { .sp-compare { grid-template-columns: 1fr 1fr; } .sp-criteria { grid-template-columns: repeat(3, 1fr); } }

    .sp-journey { display: grid; grid-template-columns: 1fr; gap: 2rem; align-items: center; }
    .sp-journey img { width: 100%; border-radius: var(--radius-xl); }
    .sp-journey h2 { font-size: 2rem; font-weight: 800; color: var(--text-primary); margin-bottom: 0.75rem; }
    .sp-journey > div > p { color: var(--text-secondary); margin-bottom: 2rem; }
    .sp-steps { list-style: none; padding: 0; margin: 0; display: grid; grid-template-columns: repeat(2, 1fr); gap: 1rem; text-align: center; font-size: 0.9rem; font-weight: 700; color: var(--text-primary); }
    @media (min-width: 900px) { .sp-journey { grid-template-columns: 1fr 2fr; } .sp-steps { grid-template-columns: repeat(5, 1fr); } }

    .sp-consult { display: grid; grid-template-columns: 1fr; gap: 2rem; background: var(--text-primary); color: #fff; border-radius: var(--radius-xl); padding: 2.5rem 2rem; }
    .sp-consult h2 { font-size: 2rem; font-weight: 800; margin-bottom: 0.75rem; color: #fff; }
    .sp-consult > div > p { color: rgba(255, 255, 255, .85); }
    .sp-consult img { display: none; width: 100%; height: 100%; object-fit: cover; border-radius: 0.75rem; }
    .sp-services { display: grid; grid-template-columns: 1fr; gap: 1rem; margin: 1.75rem 0; }
    .sp-services article { background: var(--bg-white); color: var(--text-primary); border-radius: 0.75rem; padding: 1.25rem; display: flex; flex-direction: column; min-width: 0; }
    .sp-services h3 { font-size: 1.05rem; font-weight: 700; margin-bottom: 0.4rem; }
    .sp-services p { color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 0.75rem; }
    @media (min-width: 768px) { .sp-services { grid-template-columns: repeat(3, 1fr); } }
    @media (min-width: 950px) { .sp-consult { grid-template-columns: 3fr 1fr; } .sp-consult img { display: block; } }

    /* Hover effects */
    .sp-tile img, .sp-journey img, .sp-consult img { transition: transform .4s ease, box-shadow .4s ease; }
    .sp-tile { overflow: hidden; }
    .sp-tile:hover { border-color: var(--accent-main); }
    .sp-tile:hover img { transform: scale(1.05); }
    .sp-tile:hover .sp-icon, .sp-steps li:hover .sp-icon, .sp-services article:hover .sp-icon { background: var(--accent-main); color: #fff; transform: scale(1.08); }
    .sp-icon { transition: background .3s, color .3s, transform .3s; }
    .sp-compare, .sp-consult { transition: transform .3s, box-shadow .3s; }
    .sp-compare:hover, .sp-consult:hover { transform: translateY(-4px); box-shadow: var(--shadow-xl); }
    .sp-criteria span { transition: background .25s, color .25s, transform .25s; cursor: default; }
    .sp-criteria span:hover { background: var(--accent-main); color: #fff; transform: translateY(-3px); }
    .sp-journey img:hover, .sp-consult img:hover { transform: scale(1.03); box-shadow: var(--shadow-xl); }
    .sp-steps li { transition: transform .3s, color .3s; }
    .sp-steps li:hover { transform: translateY(-4px); color: var(--accent-main); }
    .sp-services article { transition: transform .3s, box-shadow .3s; }
    .sp-services article:hover { transform: translateY(-5px); box-shadow: 0 12px 28px rgba(0, 0, 0, .25); }
    @media (prefers-reduced-motion: reduce) { .sp-tile, .sp-tile img, .sp-icon, .sp-compare, .sp-consult, .sp-criteria span, .sp-journey img, .sp-consult img, .sp-steps li, .sp-services article { transition: none; transform: none !important; } }
  </style>
@endpush

@php
  $icon = function (?string $key) {
      $def = StudyProgramsPage::icon($key);
      $paths = ($def[2] ?? false) ? '<circle cx="12" cy="12" r="9"></circle>' : '';
      foreach ($def[1] as $d) { $paths .= '<path d="'.e($d).'"></path>'; }
      return '<div class="sp-icon"><svg aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" viewBox="0 0 24 24">'.$paths.'</svg></div>';
  };
@endphp

@section('content')
  <main class="main-content">
    <!-- BANNER (giữ như trang cũ) -->
    <section
      class="cta-section animate-hidden"
      style="
        margin: 0;
        border-radius: 0;
        padding: 10rem 0 6rem;
        background-image:
          linear-gradient(135deg, rgba(20, 20, 20, 0.9) 0%, rgba(18, 38, 63, 0.8) 100%),
          url('{{ $img('sp_hero_image') }}');
        background-size: cover;
        background-position: center;
        border-bottom: 4px solid var(--accent-alt);
      "
    >
      <div class="page-container">
        <div class="text-center animate-hidden">
          <div class="section-pretitle" style="justify-content: center; margin-bottom: 1rem">
            <span style="color: var(--accent-alt); font-size: 0.9rem; text-transform: uppercase; letter-spacing: 1px;">{{ $c['sp_hero_eyebrow'] }}</span>
          </div>
          <h1 class="hero-heading" style="color: white; margin-bottom: 1rem">{{ $c['sp_hero_title'] }}</h1>
          <p class="cta-desc" style="max-width: 750px; margin: 1.5rem auto 0; font-weight: 300;">{{ $c['sp_hero_description'] }}</p>
        </div>
      </div>
    </section>

    <section class="sp-section" id="kham-pha">
      <div class="page-container">
        <div class="sp-head animate-hidden">
          <h2>{{ $c['sp_explore_title'] }}</h2>
          <p>{{ $c['sp_explore_description'] }}</p>
        </div>
        <div class="sp-tiles">
          @foreach ($c['sp_tiles'] ?? [] as $tile)
            <article class="sp-tile animate-hidden delay-{{ min($loop->iteration, 5) * 100 }}">
              <span class="sp-num">{{ sprintf('%02d', $loop->iteration) }}</span>
              {!! $icon($tile['icon'] ?? null) !!}
              @if (filled($tile['image'] ?? null))
                <img src="{{ StudyProgramsPage::imageUrl($tile['image']) }}" alt="{{ $tile['title'] ?? '' }}" loading="lazy">
              @endif
              <h3>{{ $tile['title'] ?? '' }}</h3>
              @if (filled($tile['subtitle'] ?? null))
                <small>{{ $tile['subtitle'] }}</small>
              @endif
              <p>{{ $tile['body'] ?? '' }}</p>
              @if (filled($tile['link_url'] ?? null))
                <a class="sp-link" href="{{ StudyProgramsPage::link($tile['link_url']) }}" @if ($ext($tile['link_url'])) target="_blank" rel="noopener" @endif>{{ $tile['link_label'] ?? '' }} →</a>
              @endif
            </article>
          @endforeach
        </div>
      </div>
    </section>

    <section class="sp-section" style="padding-top: 0">
      <div class="page-container">
        <div class="sp-compare animate-hidden">
          <div>
            <h2>{{ $c['sp_compare_title'] }}</h2>
            <p>{{ $c['sp_compare_description'] }}</p>
            @if (filled($c['sp_compare_url']))
              <a class="sp-btn" href="{{ StudyProgramsPage::link($c['sp_compare_url']) }}">{{ $c['sp_compare_button'] }} →</a>
            @endif
          </div>
          <div class="sp-criteria">
            @foreach ($c['sp_criteria'] ?? [] as $item)
              <span>{{ $item['label'] ?? '' }}</span>
            @endforeach
          </div>
        </div>
      </div>
    </section>

    <section class="sp-section" style="padding-top: 0">
      <div class="page-container sp-journey">
        <img src="{{ $img('sp_journey_image') }}" alt="{{ $c['sp_journey_title'] }}" loading="lazy" class="animate-hidden">
        <div class="animate-hidden">
          <h2>{{ $c['sp_journey_title'] }}</h2>
          <p>{{ $c['sp_journey_description'] }}</p>
          <ol class="sp-steps">
            @foreach ($c['sp_journey_steps'] ?? [] as $step)
              <li>{!! $icon($step['icon'] ?? null) !!}{{ $step['label'] ?? '' }}</li>
            @endforeach
          </ol>
        </div>
      </div>
    </section>

    <section class="sp-section" style="padding-top: 0">
      <div class="page-container">
        <div class="sp-consult animate-hidden">
          <div>
            <h2>{{ $c['sp_consult_title'] }}</h2>
            <p>{{ $c['sp_consult_description'] }}</p>
            <div class="sp-services">
              @foreach ($c['sp_services'] ?? [] as $service)
                <article>
                  {!! $icon($service['icon'] ?? null) !!}
                  <h3>{{ $service['title'] ?? '' }}</h3>
                  <p>{{ $service['body'] ?? '' }}</p>
                  @if (filled($service['link_url'] ?? null))
                    <a class="sp-link" href="{{ StudyProgramsPage::link($service['link_url']) }}" @if ($ext($service['link_url'])) target="_blank" rel="noopener" @endif>{{ $service['link_label'] ?? '' }} →</a>
                  @endif
                </article>
              @endforeach
            </div>
            @if (filled($c['sp_consult_url']))
              <a class="sp-btn" href="{{ StudyProgramsPage::link($c['sp_consult_url']) }}">{{ $c['sp_consult_button'] }} →</a>
            @endif
          </div>
          <img src="{{ $img('sp_consult_image') }}" alt="{{ $c['sp_consult_title'] }}" loading="lazy">
        </div>
      </div>
    </section>
  </main>
@endsection

@push('scripts')
  <script src="{{ asset('js/animations.js') }}"></script>
@endpush
