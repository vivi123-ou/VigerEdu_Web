{{-- Nội dung một bước trên trang Quy trình tư vấn: danh sách gạch đầu dòng và liên kết (nếu có). --}}
@if (! empty($step['items']))
  <ul class="step-list">
    @foreach ((array) $step['items'] as $item)
      <li>{{ $item }}</li>
    @endforeach
  </ul>
@elseif (filled($step['description'] ?? null))
  <p class="step-desc">{{ $step['description'] }}</p>
@endif
@if (filled($step['link_label'] ?? null) && filled($step['link_url'] ?? null))
  @php $external = ! str_starts_with($step['link_url'], '/'); @endphp
  <a class="step-link" href="{{ $external ? $step['link_url'] : localized_url($step['link_url']) }}" @if ($external) target="_blank" rel="noopener" @endif>{{ $step['link_label'] }} →</a>
@endif
