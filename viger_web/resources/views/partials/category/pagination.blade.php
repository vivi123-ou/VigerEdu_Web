{{-- Phân trang: trang đầu, trang cuối, trang hiện tại ±1; $posts->url() tự dùng đúng URL của trang hiện tại. --}}
@if ($posts->lastPage() > 1)
  @php
    $current = $posts->currentPage();
    $last = $posts->lastPage();
    $pages = collect([1, $last, $current - 1, $current, $current + 1])->filter(fn ($i) => $i >= 1 && $i <= $last)->unique()->sort()->values();
  @endphp
  <nav class="cat-pagination animate-hidden" aria-label="Pagination">
    @if ($current > 1)
      <a href="{{ $posts->previousPageUrl() }}" class="cat-page-link is-arrow" rel="prev" aria-label="&laquo;">&laquo;</a>
    @endif
    @foreach ($pages as $idx => $i)
      @if ($idx > 0 && $i - $pages[$idx - 1] > 1)
        <span class="cat-page-gap">…</span>
      @endif
      <a href="{{ $posts->url($i) }}" class="cat-page-link {{ $i === $current ? 'active' : '' }}" @if ($i === $current) aria-current="page" @endif>{{ $i }}</a>
    @endforeach
    @if ($posts->hasMorePages())
      <a href="{{ $posts->nextPageUrl() }}" class="cat-page-link is-arrow" rel="next" aria-label="&raquo;">&raquo;</a>
    @endif
  </nav>
@endif
