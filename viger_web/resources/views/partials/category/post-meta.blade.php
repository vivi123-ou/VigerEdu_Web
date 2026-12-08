{{-- Chuyên mục + ngày đăng của một bài viết. Biến: $post, $light (chữ sáng trên nền tối, tuỳ chọn). --}}
@php($cat = $post->category?->localized())
<div class="cat-post-meta {{ ($light ?? false) ? 'is-light' : '' }}">
  @if ($cat)
    <span class="cat-post-badge">{{ $cat->name }}</span>
  @endif
  @if ($post->created_at)
    <time datetime="{{ $post->created_at->toDateString() }}">
      {{ __('category.post_date', ['day' => $post->created_at->format('d'), 'month' => $post->created_at->format('m'), 'month_name' => $post->created_at->format('M'), 'year' => $post->created_at->format('Y')]) }}
    </time>
  @endif
</div>
