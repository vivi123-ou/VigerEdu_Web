@extends('layouts.app')

@section('title', __('blog.page_title'))

@push('styles')
  <style>
    /* ================================================
       BLOG PAGE STYLES
       ================================================ */

    .blog-hero-content {
      position: relative;
      z-index: 1;
      max-width: 55rem;
      margin: 0 auto;
    }
    .blog-hero-pretitle {
      font-size: 0.75rem;
      text-transform: uppercase;
      letter-spacing: 0.15em;
      color: rgba(255, 255, 255, 0.6);
      margin-bottom: 1rem;
      font-weight: 500;
    }

    /* Search bar floating */
    .blog-search-wrap {
      position: relative;
      z-index: 10;
      padding: 0 1.5rem;
      margin-top: -2.5rem;
      margin-bottom: 2rem;
    }
    .blog-search-bar {
      max-width: 52rem;
      margin: 0 auto;
      background: white;
      border-radius: var(--radius-xl);
      box-shadow: var(--shadow-xl);
      padding: 1.25rem 1.5rem;
      border: 1px solid var(--border-light);
    }
    .blog-search-input-wrap {
      position: relative;
      margin: 0 0 1rem;
    }
    .blog-search-input-wrap svg {
      position: absolute;
      left: 1rem;
      top: 50%;
      transform: translateY(-50%);
      color: var(--text-muted);
      width: 18px;
      height: 18px;
    }
    .blog-search-input {
      width: 100%;
      box-sizing: border-box;
      padding: 0.8rem 1rem 0.8rem 2.75rem;
      border: 1px solid var(--border-color);
      border-radius: var(--radius-lg);
      font-size: 0.9rem;
      background: var(--bg-main);
      outline: none;
      transition: border-color 0.2s ease;
      font-family: "Inter", sans-serif;
    }
    .blog-search-input:focus {
      border-color: var(--accent-main);
    }
    .blog-tags {
      display: flex;
      gap: 0.6rem;
      flex-wrap: wrap;
    }
    .blog-tag {
      display: inline-block;
      text-decoration: none;
      padding: 0.45rem 1.1rem;
      border-radius: var(--radius-full);
      font-size: 0.825rem;
      font-weight: 600;
      cursor: pointer;
      border: none;
      transition: all 0.2s ease;
    }
    .blog-tag.active {
      background: var(--accent-main);
      color: white;
    }
    .blog-tag:not(.active) {
      background: var(--bg-main);
      color: var(--text-secondary);
      border: 1px solid var(--border-color);
    }
    .blog-tag:not(.active):hover {
      border-color: var(--accent-main);
      color: var(--accent-main);
      background: white;
    }

  </style>
  @include('partials.category.styles')
@endpush

@section('content')
  <main class="main-content">
    <!-- 1. HERO -->
    <section
      class="cta-section animate-hidden"
      style="
        margin: 0;
        border-radius: 0;
        padding: 10rem 0 6rem;
        background-image:
          linear-gradient(135deg, rgba(20, 20, 20, 0.9) 0%, rgba(238, 193, 98, 0.8) 100%),
          url('https://images.unsplash.com/photo-1541339907198-e08756dedf3f?auto=format&fit=crop&w=1600&q=80');
        background-size: cover;
        background-position: center;
        border-bottom: 4px solid var(--accent-alt);
      "
    >
      <div class="blog-hero-content">
        <p class="blog-hero-pretitle">{{ __('blog.hero_pretitle') }}</p>
        <h1 class="hero-heading" style="color: white; margin-bottom: 1rem">
          {{ __('blog.hero_title') }}
        </h1>
        <p class="cta-desc" style="max-width: 750px; margin: 1.5rem auto 2.5rem; font-weight: 300;">
          {{ __('blog.hero_description') }}
        </p>
      </div>
    </section>

    <!-- Search Bar Floating -->
    <div class="blog-search-wrap">
      <div class="blog-search-bar animate-hidden">
        {{-- Form GET nên không cần @csrf --}}
        <form action="{{ localized_url('/blog') }}" method="get" class="blog-search-input-wrap">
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
              d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
            />
          </svg>
          @if ($activeCategory !== null)
            <input type="hidden" name="category" value="{{ $activeCategory }}" />
          @endif
          <input
            type="text"
            name="q"
            value="{{ $q }}"
            class="blog-search-input"
            placeholder="{{ __('blog.search_placeholder') }}"
          />
        </form>
        <div class="blog-tags">
          <a href="{{ localized_url('/blog') }}" class="blog-tag {{ $activeCategory === null ? 'active' : '' }}">{{ __('blog.all') }}</a>
          @foreach ($categories as $c)
            <a
              href="{{ localized_url('/blog?category=' . $c->id) }}"
              class="blog-tag {{ $activeCategory == $c->id ? 'active' : '' }}"
              >{{ $c->name }}</a
            >
          @endforeach
        </div>
      </div>
    </div>

    <!-- BÀI NỔI BẬT + DANH SÁCH BÀI VIẾT + CỘT BÀI MỚI NHẤT (bố cục chung với trang chuyên mục) -->
    {{-- Đang tìm kiếm/lọc: ẩn cột bài mới nhất để kết quả không lẫn bài không khớp --}}
    @php($filtering = $activeCategory !== null || $q !== '')
    <div class="cat-page">
      <div class="cat-layout {{ $filtering ? 'is-single' : '' }}">
        <div>
          <div class="cat-heading">
            <h2>{{ __('blog.latest_heading') }}</h2>
            @if ($posts->total() > 0)
              <span>{{ trans_choice('category.post_count', $posts->total(), ['count' => $posts->total()]) }}</span>
            @endif
          </div>

          @if ($featured)
            @include('partials.category.featured-post', ['post' => $featured])
          @endif

          @if ($posts->isNotEmpty())
            <div class="cat-grid">
              @foreach ($posts as $post)
                @include('partials.category.post-card', ['post' => $post])
              @endforeach
            </div>
          @elseif (! $featured)
            <div class="cat-empty"><p>{{ __('category.empty') }}</p></div>
          @endif

          {{-- $posts->url() giữ ?category= và ?q= nhờ withQueryString() ở controller --}}
          @include('partials.category.pagination', ['posts' => $posts])
        </div>

        @unless ($filtering)
          @include('partials.category.latest-sidebar', ['latestPosts' => $latestPosts])
        @endunless
      </div>
    </div>

    @include('partials.cta-section')
  </main>
@endsection

@push('scripts')
  <script src="{{ asset('js/animations.js') }}"></script>
@endpush