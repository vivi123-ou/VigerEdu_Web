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
  @include('partials.category.styles')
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
    <div class="cat-page">
    <div class="cat-layout">
      <div>
        <div class="cat-heading">
          <h2>{{ __('category.posts_label') }}</h2>
          @if ($posts->total() > 0)
            <span>{{ trans_choice('category.post_count', $posts->total(), ['count' => $posts->total()]) }}</span>
          @endif
        </div>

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
    </div>

    @yield('after_content')
  </main>
@endsection

@push('scripts')
  <script src="{{ asset('js/animations.js') }}"></script>
@endpush
