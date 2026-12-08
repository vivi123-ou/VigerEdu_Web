{{-- Thẻ bài viết trong lưới. Biến: $post. --}}
<a href="{{ $post->pageUrl() }}" class="cat-card animate-hidden">
  <div class="cat-card-img">
    <img src="{{ $post->featured_image_url ?: \App\Support\CategoryListing::FALLBACK_IMAGE }}" alt="{{ $post->title }}" loading="lazy" />
  </div>
  <div class="cat-card-body">
    @include('partials.category.post-meta', ['post' => $post])
    <h3 class="cat-card-title">{{ $post->title }}</h3>
    @if (filled($post->excerpt))
      <p class="cat-card-excerpt">{{ $post->excerpt }}</p>
    @endif
    <span class="cat-card-link">{{ __('category.view_details') }} &rarr;</span>
  </div>
</a>
