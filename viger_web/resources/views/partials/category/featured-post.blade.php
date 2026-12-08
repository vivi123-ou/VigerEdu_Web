{{-- Bài nổi bật (bài mới nhất ở trang 1). Biến: $post. --}}
<a href="{{ $post->pageUrl() }}" class="cat-featured animate-hidden">
  <div class="cat-featured-img">
    <img src="{{ $post->featured_image_url ?: \App\Support\CategoryListing::FALLBACK_IMAGE }}" alt="{{ $post->title }}" />
  </div>
  <div class="cat-featured-body">
    <span class="cat-featured-label">{{ __('category.featured') }}</span>
    @include('partials.category.post-meta', ['post' => $post, 'light' => true])
    <h2 class="cat-featured-title">{{ $post->title }}</h2>
    @if (filled($post->excerpt))
      <p class="cat-featured-excerpt">{{ $post->excerpt }}</p>
    @endif
    <span class="cat-card-link">{{ __('category.view_details') }} &rarr;</span>
  </div>
</a>
