@extends('layouts.app')

{{--
  Layout dùng chung cho mọi trang "danh sách bài viết theo chuyên mục"
  (education.*, consult.*, blog.*, chuong-trinh-hoc, chuyên mục thêm từ admin).

  Trang con chỉ cần khai báo các section:
    title            : tiêu đề tab
    banner_image     : URL ảnh nền banner
    banner_color     : màu cuối của gradient, vd 'rgba(193, 18, 31, 0.8)'
    banner_pretitle  : dòng nhỏ phía trên tiêu đề
    banner_heading   : tiêu đề lớn
    banner_desc      : đoạn mô tả
    after_content    : (tuỳ chọn) khối HTML hiển thị dưới danh sách, vd CTA

  Controller cần truyền: $posts (paginator), $latestPosts (collection).
  Các khối nằm ở resources/views/partials/category/*.
--}}

@php
  // Trang 1: bài mới nhất làm bài nổi bật, các bài còn lại vào lưới. Trang sau: tất cả vào lưới.
  $featured = $posts->onFirstPage() && $posts->count() > 1 ? $posts->first() : null;
  $gridPosts = $featured ? $posts->getCollection()->slice(1) : $posts->getCollection();
@endphp

@push('styles')
  <style>
    .cat-layout {
      display: grid;
      grid-template-columns: minmax(0, 1fr);
      gap: 3rem;
      padding: 4rem 1.25rem 5rem;
      max-width: 80rem;
      margin: 0 auto;
    }
    @media (min-width: 1024px) {
      .cat-layout { grid-template-columns: minmax(0, 1fr) 340px; padding: 5rem 1.5rem 6rem; }
    }
    .cat-section-label {
      display: inline-block;
      color: var(--accent-alt-hover);
      background-color: #fff9e6;
      padding: 0.35rem 1rem;
      border-radius: var(--radius-full);
      font-size: 0.8rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      margin-bottom: 1.5rem;
    }
    .cat-muted { color: var(--text-muted); font-size: 0.9rem; }

    /* Chuyên mục + ngày */
    .cat-post-meta {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 0.5rem 0.75rem;
      font-size: 0.8rem;
      color: var(--text-muted);
      margin-bottom: 0.75rem;
    }
    .cat-post-badge {
      color: var(--accent-main);
      background: rgba(193, 18, 31, 0.08);
      padding: 0.2rem 0.65rem;
      border-radius: var(--radius-full);
      font-weight: 700;
      font-size: 0.72rem;
      text-transform: uppercase;
      letter-spacing: 0.3px;
    }
    .cat-post-meta.is-light { color: rgba(255, 255, 255, 0.75); }
    .cat-post-meta.is-light .cat-post-badge { color: var(--text-primary); background: var(--accent-alt); }

    /* Bài nổi bật */
    .cat-featured {
      display: grid;
      grid-template-columns: 1fr;
      background: var(--text-primary);
      border-radius: var(--radius-xl);
      overflow: hidden;
      margin-bottom: 2rem;
      text-decoration: none;
      box-shadow: var(--shadow-md);
      transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    .cat-featured:hover { transform: translateY(-4px); box-shadow: var(--shadow-xl); }
    @media (min-width: 768px) { .cat-featured { grid-template-columns: 1.15fr 1fr; } }
    .cat-featured-img { aspect-ratio: 16 / 10; overflow: hidden; background: #1a1d24; }
    @media (min-width: 768px) { .cat-featured-img { aspect-ratio: auto; min-height: 100%; } }
    .cat-featured-img img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.5s ease; }
    .cat-featured:hover .cat-featured-img img { transform: scale(1.04); }
    .cat-featured-body { padding: 1.75rem; display: flex; flex-direction: column; justify-content: center; }
    @media (min-width: 768px) { .cat-featured-body { padding: 2.25rem; } }
    .cat-featured-label {
      color: var(--accent-alt);
      font-size: 0.75rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 1px;
      margin-bottom: 0.75rem;
    }
    .cat-featured-title {
      color: #fff;
      font-size: clamp(1.3rem, 2.2vw, 1.65rem);
      font-weight: 800;
      line-height: 1.35;
      margin: 0 0 0.75rem;
      display: -webkit-box;
      -webkit-line-clamp: 3;
      -webkit-box-orient: vertical;
      overflow: hidden;
    }
    .cat-featured-excerpt {
      color: rgba(255, 255, 255, 0.78);
      font-size: 0.95rem;
      line-height: 1.6;
      margin: 0 0 1.25rem;
      display: -webkit-box;
      -webkit-line-clamp: 3;
      -webkit-box-orient: vertical;
      overflow: hidden;
    }
    .cat-featured .cat-card-link { color: var(--accent-alt); }

    /* Lưới thẻ */
    .cat-grid { display: grid; grid-template-columns: 1fr; gap: 1.5rem; }
    @media (min-width: 640px) { .cat-grid { grid-template-columns: repeat(2, 1fr); } }
    .cat-card {
      display: flex;
      flex-direction: column;
      background: var(--bg-white);
      border: 1px solid var(--border-light);
      border-radius: var(--radius-xl);
      overflow: hidden;
      text-decoration: none;
      height: 100%;
      box-shadow: var(--shadow-sm);
      transition: transform 0.3s ease, box-shadow 0.3s ease, border-color 0.3s ease;
    }
    .cat-card:hover { transform: translateY(-5px); box-shadow: var(--shadow-xl); border-color: rgba(193, 18, 31, 0.25); }
    .cat-card-img { aspect-ratio: 16 / 10; overflow: hidden; background: var(--bg-main); }
    .cat-card-img img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.5s ease; }
    .cat-card:hover .cat-card-img img { transform: scale(1.05); }
    .cat-card-body { padding: 1.25rem 1.35rem 1.4rem; display: flex; flex-direction: column; flex: 1; }
    .cat-card-title {
      color: var(--text-primary);
      font-size: 1.08rem;
      font-weight: 700;
      line-height: 1.45;
      margin: 0 0 0.6rem;
      display: -webkit-box;
      -webkit-line-clamp: 2;
      -webkit-box-orient: vertical;
      overflow: hidden;
      transition: color 0.2s ease;
    }
    .cat-card:hover .cat-card-title { color: var(--accent-main); }
    .cat-card-excerpt {
      color: var(--text-secondary);
      font-size: 0.9rem;
      line-height: 1.6;
      margin: 0 0 1rem;
      display: -webkit-box;
      -webkit-line-clamp: 3;
      -webkit-box-orient: vertical;
      overflow: hidden;
    }
    .cat-card-link {
      margin-top: auto;
      font-size: 0.85rem;
      font-weight: 700;
      color: var(--accent-main);
      transition: transform 0.2s ease;
      display: inline-block;
    }
    .cat-card:hover .cat-card-link, .cat-featured:hover .cat-card-link { transform: translateX(4px); }

    /* Không có bài */
    .cat-empty {
      text-align: center;
      padding: 3.5rem 1.5rem;
      background: var(--bg-white);
      border-radius: var(--radius-xl);
      border: 1px dashed var(--border-color);
    }
    .cat-empty svg { width: 44px; height: 44px; color: var(--text-muted); margin-bottom: 0.75rem; }
    .cat-empty p { color: var(--text-muted); font-size: 1.05rem; margin: 0; }

    /* Phân trang */
    .cat-pagination { display: flex; flex-wrap: wrap; justify-content: center; align-items: center; gap: 0.5rem; margin-top: 3rem; }
    .cat-page-link {
      min-width: 42px;
      height: 42px;
      padding: 0 0.75rem;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      border-radius: var(--radius-full);
      border: 1px solid var(--border-color);
      background: var(--bg-white);
      color: var(--text-primary);
      font-weight: 700;
      font-size: 0.9rem;
      text-decoration: none;
      transition: all 0.2s ease;
    }
    .cat-page-link:hover { border-color: var(--accent-main); color: var(--accent-main); }
    .cat-page-link.active { background: var(--accent-main); border-color: var(--accent-main); color: #fff; }
    .cat-page-gap { color: var(--text-muted); padding: 0 0.25rem; }

    /* Cột bài mới nhất */
    @media (min-width: 1024px) { .cat-sidebar { position: sticky; top: 110px; align-self: start; } }
    .cat-sidebar-title {
      font-size: 1.1rem;
      font-weight: 800;
      text-transform: uppercase;
      margin: 0 0 1.25rem;
      padding-left: 0.75rem;
      border-left: 4px solid var(--accent-main);
      color: var(--text-primary);
    }
    .cat-sidebar-list {
      background: var(--bg-main);
      border: 1px solid var(--border-color);
      border-radius: var(--radius-xl);
      padding: 1.25rem;
      display: flex;
      flex-direction: column;
      gap: 1rem;
    }
    .cat-sidebar-item { display: flex; gap: 0.9rem; align-items: flex-start; text-decoration: none; color: var(--text-primary); }
    .cat-sidebar-item + .cat-sidebar-item { padding-top: 1rem; border-top: 1px solid var(--border-light); }
    .cat-sidebar-thumb { width: 84px; aspect-ratio: 4 / 3; flex-shrink: 0; border-radius: 0.5rem; overflow: hidden; background: var(--bg-main); }
    .cat-sidebar-thumb img { width: 100%; height: 100%; object-fit: cover; }
    .cat-sidebar-text {
      font-size: 0.92rem;
      font-weight: 700;
      line-height: 1.4;
      display: -webkit-box;
      -webkit-line-clamp: 2;
      -webkit-box-orient: vertical;
      overflow: hidden;
      transition: color 0.2s ease;
    }
    .cat-sidebar-item:hover .cat-sidebar-text { color: var(--accent-main); }
    .cat-sidebar-date { display: block; margin-top: 0.3rem; font-size: 0.75rem; color: var(--text-muted); }
  </style>
@endpush

@section('content')
  <main class="main-content">
    <!-- BANNER CHUYÊN MỤC -->
    <section
      class="cta-section animate-hidden"
      style="
        margin: 0;
        border-radius: 0;
        padding: 10rem 0 6rem;
        background-image:
          linear-gradient(135deg, rgba(20, 20, 20, 0.9) 0%, @yield('banner_color') 100%),
          url('@yield('banner_image')');
        background-size: cover;
        background-position: center;
        border-bottom: 4px solid var(--accent-alt);
      "
    >
      <div class="page-container">
        <div class="text-center animate-hidden">
          <div class="section-pretitle" style="justify-content: center; margin-bottom: 1rem">
            <span style="color: var(--accent-alt); font-size: 0.9rem; text-transform: uppercase; letter-spacing: 1px;">@yield('banner_pretitle')</span>
          </div>
          <h1 class="hero-heading" style="color: white; margin-bottom: 1rem">@yield('banner_heading')</h1>
          <p class="cta-desc" style="max-width: 750px; margin: 1.5rem auto 0; font-weight: 300;">@yield('banner_desc')</p>
        </div>
      </div>
    </section>

    <!-- BÀI VIẾT + CỘT BÀI MỚI NHẤT -->
    <div class="cat-layout">
      <div>
        <span class="cat-section-label animate-hidden">{{ __('category.posts_label') }}</span>

        @if ($posts->isNotEmpty())
          @if ($featured)
            @include('partials.category.featured-post', ['post' => $featured])
          @endif

          @if ($gridPosts->isNotEmpty())
            <div class="cat-grid">
              @foreach ($gridPosts as $post)
                @include('partials.category.post-card', ['post' => $post])
              @endforeach
            </div>
          @endif
        @else
          <div class="cat-empty">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
              <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
            </svg>
            <p>{{ __('category.empty') }}</p>
          </div>
        @endif

        @include('partials.category.pagination', ['posts' => $posts])
      </div>

      @include('partials.category.latest-sidebar', ['latestPosts' => $latestPosts])
    </div>

    @yield('after_content')
  </main>
@endsection

@push('scripts')
  <script src="{{ asset('js/animations.js') }}"></script>
@endpush
