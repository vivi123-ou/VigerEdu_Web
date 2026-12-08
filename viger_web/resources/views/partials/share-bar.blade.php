{{-- Thanh chia sẻ bài viết. Biến: $shareUrl, $shareTitle. Ảnh/tiêu đề xem trước lấy từ thẻ og: của trang. --}}
@php($encodedUrl = urlencode($shareUrl))
<div class="share-bar" data-share-url="{{ $shareUrl }}" data-share-title="{{ $shareTitle }}">
  <span class="share-bar__label">Chia sẻ:</span>
  <a class="share-btn share-btn--facebook" target="_blank" rel="noopener"
     href="https://www.facebook.com/sharer/sharer.php?u={{ $encodedUrl }}"
     aria-label="Chia sẻ lên Facebook" data-share-popup>
    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M22 12a10 10 0 1 0-11.56 9.88v-6.99H7.9V12h2.54V9.8c0-2.5 1.49-3.89 3.78-3.89 1.09 0 2.24.2 2.24.2v2.46h-1.26c-1.24 0-1.63.77-1.63 1.56V12h2.78l-.44 2.89h-2.34v6.99A10 10 0 0 0 22 12z"/></svg>
    <span>Facebook</span>
  </a>
  <a class="share-btn share-btn--zalo" target="_blank" rel="noopener"
     href="https://sp.zalo.me/share_inline?url={{ $encodedUrl }}" aria-label="Chia sẻ qua Zalo" data-share-popup>
    <span class="share-btn__zalo-mark" aria-hidden="true">Z</span>
    <span>Zalo</span>
  </a>
  <button type="button" class="share-btn share-btn--copy" data-share-copy aria-label="Sao chép liên kết">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
    <span data-share-copy-label>Sao chép link</span>
  </button>
  <button type="button" class="share-btn share-btn--native" data-share-native hidden aria-label="Chia sẻ">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.59 13.51 6.83 3.98M15.41 6.51l-6.82 3.98"/></svg>
    <span>Khác…</span>
  </button>
</div>

@once
  @push('styles')
    <style>
      .share-bar { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; margin: 1.5rem 0 0; }
      .share-bar__label { font-size: .875rem; font-weight: 600; color: var(--text-secondary); margin-right: .25rem; }
      .share-btn { display: inline-flex; align-items: center; gap: .4rem; padding: .45rem .9rem; border-radius: 999px; border: 1px solid var(--border-color); background: #fff; color: var(--text-primary); font-size: .85rem; font-weight: 600; text-decoration: none; cursor: pointer; transition: all .2s ease; font-family: inherit; }
      .share-btn svg { width: 16px; height: 16px; }
      .share-btn--facebook { background: #1877f2; border-color: #1877f2; color: #fff; }
      .share-btn--facebook:hover { background: #0f63d1; }
      .share-btn--zalo { background: #0068ff; border-color: #0068ff; color: #fff; }
      .share-btn--zalo:hover { background: #0054cc; }
      .share-btn__zalo-mark { width: 16px; height: 16px; border-radius: 4px; background: #fff; color: #0068ff; font-weight: 800; font-size: 11px; display: inline-flex; align-items: center; justify-content: center; }
      .share-btn--copy:hover, .share-btn--native:hover { border-color: var(--accent-main); color: var(--accent-main); }
    </style>
  @endpush
  @push('scripts')
    <script>
      document.querySelectorAll('.share-bar').forEach(function (bar) {
        var url = bar.dataset.shareUrl, title = bar.dataset.shareTitle;
        bar.querySelectorAll('[data-share-popup]').forEach(function (a) {
          a.addEventListener('click', function (e) {
            if (window.matchMedia('(max-width: 768px)').matches) return; // di động: mở thẳng app/tab
            e.preventDefault();
            window.open(a.href, 'share', 'width=620,height=560,noopener');
          });
        });
        var copy = bar.querySelector('[data-share-copy]');
        copy.addEventListener('click', function () {
          var label = copy.querySelector('[data-share-copy-label]');
          var done = function () { label.textContent = 'Đã sao chép!'; setTimeout(function () { label.textContent = 'Sao chép link'; }, 2000); };
          if (navigator.clipboard) { navigator.clipboard.writeText(url).then(done); }
          else { var t = document.createElement('textarea'); t.value = url; document.body.appendChild(t); t.select(); document.execCommand('copy'); t.remove(); done(); }
        });
        var nativeBtn = bar.querySelector('[data-share-native]');
        if (navigator.share) {
          nativeBtn.hidden = false;
          nativeBtn.addEventListener('click', function () { navigator.share({ title: title, url: url }).catch(function () {}); });
        }
      });
    </script>
  @endpush
@endonce
