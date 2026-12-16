{{-- Chatbot AI: nút nổi góc phải dưới + cửa sổ chat --}}
@php
  // Chatbot Python hiện chỉ trả lời tiếng Việt -> trang tiếng Anh dùng câu trả lời soạn sẵn
  $chatbotEndpoint = app()->getLocale() === 'vi' && config('services.chatbot.url')
      ? rtrim(config('services.chatbot.url'), '/') . '/chat' : '';

  // Bật/tắt và link nút Zalo, nút Chatbot: quản trị ở trang Liên hệ
  try {
    $showChatbot = \App\Support\ContactPage::get('float_show_chatbot') !== '0';
    $zaloUrl = \App\Support\ContactPage::get('float_show_zalo') !== '0' ? \App\Support\ContactPage::get('social_zalo') : null;
  } catch (\Throwable) {
    $showChatbot = true;
    $zaloUrl = null;
  }
@endphp

@if (! $showChatbot)
  @if (filled($zaloUrl))
    <div class="chatbot">
      <div class="chatbot-buttons">
        <a class="zalo-float" href="{{ $zaloUrl }}" target="_blank" rel="noopener" aria-label="{{ __('chatbot.zalo') }}" title="{{ __('chatbot.zalo') }}">
          <span aria-hidden="true">Zalo</span>
        </a>
      </div>
    </div>
  @endif
@else
<div class="chatbot" id="chatbot" data-i18n='@json(__("chatbot"))' data-endpoint="{{ $chatbotEndpoint }}">
  <div
    class="chatbot-window"
    id="chatbot-window"
    role="dialog"
    aria-modal="false"
    aria-labelledby="chatbot-title"
    hidden
  >
    {{-- Góc kéo giãn (trên-trái, vì khung neo ở góc phải dưới) --}}
    <div class="chatbot-resize" id="chatbot-resize" title="{{ __('chatbot.resize') }}" aria-hidden="true"></div>

    <div class="chatbot-header">
      <div class="chatbot-header-info">
        <span class="chatbot-avatar" aria-hidden="true">
          <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect x="3" y="8" width="18" height="12" rx="3" />
            <path d="M12 8V4" />
            <circle cx="12" cy="3" r="1" />
            <circle cx="9" cy="14" r="1" fill="currentColor" />
            <circle cx="15" cy="14" r="1" fill="currentColor" />
          </svg>
        </span>
        <div>
          <div class="chatbot-title" id="chatbot-title">{{ __('chatbot.title') }}</div>
          <div class="chatbot-status"><span class="chatbot-dot"></span> {{ __('chatbot.status') }}</div>
        </div>
      </div>
      <div class="chatbot-header-actions">
      <button type="button" class="chatbot-close chatbot-expand" id="chatbot-expand" aria-label="{{ __('chatbot.expand') }}" title="{{ __('chatbot.expand') }}" aria-pressed="false">
        <svg class="chatbot-icon-expand" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7" />
        </svg>
        <svg class="chatbot-icon-shrink" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M4 14h6v6M20 10h-6V4M14 10l7-7M3 21l7-7" />
        </svg>
      </button>
      <button type="button" class="chatbot-close" id="chatbot-close" aria-label="{{ __('chatbot.close') }}">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
          <path d="M18 6 6 18M6 6l12 12" />
        </svg>
      </button>
      </div>
    </div>

    <div class="chatbot-messages" id="chatbot-messages" aria-live="polite">
      <div class="chatbot-msg chatbot-msg-bot">
        {{ __('chatbot.greeting') }}
      </div>
    </div>

    <div class="chatbot-suggestions" id="chatbot-suggestions">
      @foreach (\App\Support\ChatbotChips::for(app()->getLocale()) as $chip)
        <button type="button" class="chatbot-chip">{{ $chip }}</button>
      @endforeach
    </div>

    {{-- Nút cố định: không mất sau mỗi câu trả lời (khác nút gợi ý ở trên) --}}
    <div class="chatbot-pinned" id="chatbot-pinned">
      <button type="button" class="chatbot-chip chatbot-chip-live" id="chatbot-live">{{ __('chatbot.live_chat') }}</button>
    </div>

    <form class="chatbot-form" id="chatbot-form" autocomplete="off">
      <input
        type="text"
        class="chatbot-input"
        id="chatbot-input"
        placeholder="{{ __('chatbot.placeholder') }}"
        aria-label="{{ __('chatbot.input_label') }}"
        maxlength="500"
      />
      <button type="submit" class="chatbot-send" aria-label="{{ __('chatbot.send') }}">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M22 2 11 13" />
          <path d="M22 2 15 22l-4-9-9-4 20-7z" />
        </svg>
      </button>
    </form>
  </div>

  <div class="chatbot-buttons">
  @if (filled($zaloUrl))
    <a class="zalo-float" href="{{ $zaloUrl }}" target="_blank" rel="noopener" aria-label="{{ __('chatbot.zalo') }}" title="{{ __('chatbot.zalo') }}">
      <span aria-hidden="true">Zalo</span>
    </a>
  @endif
  <button
    type="button"
    class="chatbot-toggle"
    id="chatbot-toggle"
    aria-label="{{ __('chatbot.open') }}"
    aria-controls="chatbot-window"
    aria-expanded="false"
  >
    <svg class="chatbot-icon-open" viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
      <path d="M8 10h.01M12 10h.01M16 10h.01" />
    </svg>
    <svg class="chatbot-icon-close" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
      <path d="M18 6 6 18M6 6l12 12" />
    </svg>

  </button>
</div>
</div>
@endif
