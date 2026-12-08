{{-- Cột bài mới nhất. Biến: $latestPosts. --}}
<aside class="cat-sidebar animate-hidden delay-300">
  <h2 class="cat-sidebar-title">{{ __('category.latest_posts') }}</h2>
  <div class="cat-sidebar-list">
    @forelse ($latestPosts as $p)
      <a href="{{ $p->pageUrl() }}" class="cat-sidebar-item">
        <div class="cat-sidebar-thumb">
          <img src="{{ $p->featured_image_url ?: \App\Support\CategoryListing::FALLBACK_IMAGE }}" alt="" loading="lazy" />
        </div>
        <div>
          <div class="cat-sidebar-text">{{ $p->title }}</div>
          @if ($p->created_at)
            <time class="cat-sidebar-date" datetime="{{ $p->created_at->toDateString() }}">{{ __('category.post_date', ['day' => $p->created_at->format('d'), 'month' => $p->created_at->format('m'), 'month_name' => $p->created_at->format('M'), 'year' => $p->created_at->format('Y')]) }}</time>
          @endif
        </div>
      </a>
    @empty
      <span class="cat-muted">{{ __('category.no_posts') }}</span>
    @endforelse
  </div>
</aside>
