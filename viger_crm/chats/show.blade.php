@extends('crm::layouts.app')

@section('title', 'Phiên chat '.$session->session_code)
@section('breadcrumb', 'Phiên chat '.$session->session_code)

@section('content')
    <div class="page-head">
        <div>
            <h1>Phiên chat {{ $session->session_code }}</h1>
            <p class="muted">
                {{ $session->channelLabel() }}
                · bắt đầu {{ $session->started_at?->format('H:i d/m/Y') ?? '—' }}
                · {{ $session->message_count }} tin nhắn
            </p>
        </div>
        <a href="{{ route('crm.chats.index') }}" class="btn btn-ghost">← Danh sách hội thoại</a>
    </div>

    <p class="page-help">
        <span>?</span>
        @if ($session->lead)
            Phiên này đã gắn với hồ sơ khách
            <a href="{{ route('crm.leads.show', $session->lead_id) }}" class="link-strong">{{ $session->lead->full_name }}</a>.
        @elseif ($session->contact_phone || $session->contact_email)
            Khách đã để lại liên hệ nhưng CRM chưa có hồ sơ khớp. Khi hồ sơ được tạo (thường sau vài giây), phiên sẽ tự gắn khi mở lại trang này.
        @else
            Khách chưa để lại số điện thoại hay email, nên phiên chưa gắn với hồ sơ nào.
        @endif
    </p>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    @if ($canTeach)
        <p class="page-help">
            <span>?</span>
            Bot trả lời chưa đúng hoặc chưa đủ? Bấm <strong>Dạy bot</strong> dưới câu trả lời đó để tạo mục tri thức mới
            hoặc bổ sung từ khóa cho mục có sẵn. Chatbot dùng nội dung mới sau khoảng 1 phút.
        </p>
    @endif

    @php($mine = $session->isTakenOver() && $session->agent_id === auth()->id())
    @if ($canReply)
        <section class="card takeover-bar {{ $session->isTakenOver() ? 'is-agent' : '' }}" id="takeoverBar">
            @if (! $session->isTakenOver())
                <p>@if ($session->needs_agent_at)<span class="badge badge-amber">Khách đang chờ từ {{ $session->needs_agent_at->format('H:i') }}</span> @endif<strong>Bot đang trả lời.</strong> Tiếp quản để bot ngừng trả lời và bạn nhắn trực tiếp với khách trên khung chat website.</p>
                <form method="POST" action="{{ route('crm.chats.takeover', $session->id) }}">
                    @csrf
                    <button type="submit" class="btn btn-primary">Tiếp quản</button>
                </form>
            @elseif ($mine)
                <p><strong>Bạn đang trả lời thay bot.</strong> Khách thấy tin của bạn trong vài giây. Sau {{ \App\Models\ChatSession::AGENT_IDLE_MINUTES }} phút không nhắn, phiên tự về bot.</p>
                <form method="POST" action="{{ route('crm.chats.release', $session->id) }}">
                    @csrf
                    <button type="submit" class="btn btn-outline">Trả lại cho bot</button>
                </form>
            @else
                <p><strong>{{ $session->agent?->full_name ?: 'Tư vấn viên khác' }} đang trả lời phiên này.</strong></p>
                <form method="POST" action="{{ route('crm.chats.release', $session->id) }}"
                      onsubmit="return confirm('Trả phiên này lại cho bot? Người đang trả lời sẽ không nhắn được nữa.')">
                    @csrf
                    <button type="submit" class="btn btn-ghost">Trả lại cho bot</button>
                </form>
            @endif
        </section>
    @endif

    <section class="card chat-transcript" id="chatTranscript" data-feed="{{ route('crm.chats.feed', $session->id) }}"
             data-last-id="{{ $session->messages->max('id') ?? 0 }}">
        @foreach ($session->messages as $m)
            <div class="chat-msg chat-{{ $m->role }}">
                <div class="chat-bubble">{!! nl2br(e($m->text)) !!}</div>
                <p class="chat-meta">
                    {{ $m->role === 'agent' && $m->author ? $m->author->displayName() : $m->roleLabel() }} · {{ $m->sent_at->format('H:i d/m/Y') }}
                    @if ($t = $taught->get($m->id))
                        · <span class="badge badge-green">Đã dạy: {{ $t->title }}</span>
                    @endif
                </p>
                @if ($canTeach && isset($drafts[$m->id]))
                    @php($d = $drafts[$m->id])
                    @php($open = old('_message') == $m->id)
                    <details class="teach-box" @if ($open) open @endif>
                        <summary>Dạy bot</summary>
                        <form method="POST" action="{{ route('crm.chats.teach', [$session->id, $m->id]) }}" class="teach-form">
                            @csrf
                            <input type="hidden" name="_message" value="{{ $m->id }}">
                            <p class="muted">Khách hỏi: “{{ \Illuminate\Support\Str::limit($d['question'], 160) }}”</p>
                            <label class="field">
                                <span>Lưu vào</span>
                                <select name="knowledge_id">
                                    <option value="">Tạo mục tri thức mới</option>
                                    @foreach ($knowledge as $k)
                                        <option value="{{ $k->id }}" @selected($open && old('knowledge_id') == $k->id)>Bổ sung cho: {{ $k->title }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="field">
                                <span>Câu hỏi tiêu biểu (khi tạo mục mới)</span>
                                <input type="text" name="title" maxlength="255" value="{{ $open ? old('title') : $d['question'] }}">
                            </label>
                            <label class="field">
                                <span>Từ khóa, cách nhau bằng dấu phẩy. Nên rút gọn còn cụm chính, ví dụ: hoc phi, tien hoc</span>
                                <input type="text" name="keywords" maxlength="1000" required value="{{ $open ? old('keywords') : $d['keywords'] }}">
                            </label>
                            <label class="field">
                                <span>Câu trả lời đúng (khi bổ sung mục có sẵn, để trống = giữ câu trả lời cũ)</span>
                                <textarea name="answer" rows="5" maxlength="3000">{{ $open ? old('answer') : $d['answer'] }}</textarea>
                            </label>
                            <label class="chip">
                                <input type="hidden" name="is_active" value="0">
                                <input type="checkbox" name="is_active" value="1" @checked(! $open || old('is_active'))> Bật ngay cho chatbot
                            </label>
                            <button type="submit" class="btn btn-primary">Lưu tri thức</button>
                        </form>
                    </details>
                @endif
            </div>
        @endforeach
    </section>

    @if ($canReply && $mine)
        <form method="POST" action="{{ route('crm.chats.reply', $session->id) }}" class="card chat-reply" id="chatReply">
            @csrf
            <textarea name="text" rows="2" maxlength="2000" required placeholder="Nhắn cho khách... (Enter để gửi, Shift+Enter xuống dòng)"></textarea>
            <button type="submit" class="btn btn-primary">Gửi</button>
        </form>
    @endif
@endsection

@push('scripts')
    <script>
        (function () {
            var box = document.getElementById('chatTranscript');
            var lastId = parseInt(box.dataset.lastId, 10) || 0;
            var wasTakenOver = {{ $session->isTakenOver() ? 'true' : 'false' }};
            var token = document.querySelector('meta[name="csrf-token"]').content;

            function bubble(m) {
                if (m.id <= lastId) return;
                lastId = m.id;
                var wrap = document.createElement('div');
                wrap.className = 'chat-msg chat-' + m.role;
                var b = document.createElement('div');
                b.className = 'chat-bubble';
                b.textContent = m.text;
                var meta = document.createElement('p');
                meta.className = 'chat-meta';
                meta.textContent = m.label + ' · ' + m.at;
                wrap.appendChild(b);
                wrap.appendChild(meta);
                box.appendChild(wrap);
                wrap.scrollIntoView({ block: 'nearest' });
            }

            // Tin mới (khách / bot / tư vấn viên khác) mỗi 4 giây; trạng thái tiếp quản đổi => tải lại trang cho đúng nút
            function poll() {
                if (document.hidden) return;
                fetch(box.dataset.feed + '?after_id=' + lastId, { headers: { 'Accept': 'application/json' } })
                    .then(function (r) { return r.ok ? r.json() : null; })
                    .then(function (data) {
                        if (!data) return;
                        data.messages.forEach(bubble);
                        if (data.taken_over !== wasTakenOver) location.reload();
                    }).catch(function () {});
            }
            setInterval(poll, 4000);

            var form = document.getElementById('chatReply');
            if (!form) return;
            var input = form.querySelector('textarea');
            input.focus();
            input.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); form.requestSubmit(); }
            });
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                var text = input.value.trim();
                if (!text) return;
                input.disabled = true;
                fetch(form.action, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                    body: JSON.stringify({ text: text })
                }).then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); })
                  .then(function (res) {
                      if (!res.ok) { alert(res.d.message || 'Không gửi được tin nhắn.'); return; }
                      input.value = '';
                      bubble(res.d.message);
                  })
                  .catch(function () { alert('Mất kết nối, thử gửi lại.'); })
                  .finally(function () { input.disabled = false; input.focus(); });
            });
        })();
    </script>
@endpush

@push('styles')
    <style>
        .chat-transcript { display: flex; flex-direction: column; gap: 12px; padding: 20px; max-width: 820px; }
        .chat-msg { display: flex; flex-direction: column; max-width: 78%; }
        .chat-msg.chat-user { align-self: flex-end; align-items: flex-end; }
        .chat-msg.chat-assistant, .chat-msg.chat-agent { align-self: flex-start; }
        .chat-bubble { padding: 10px 14px; border-radius: 14px; line-height: 1.5; white-space: normal; word-break: break-word; }
        .chat-user .chat-bubble { background: #c8102e; color: #fff; border-bottom-right-radius: 4px; }
        .chat-assistant .chat-bubble { background: #f1f3f6; color: #1f2937; border-bottom-left-radius: 4px; }
        .chat-agent .chat-bubble { background: #e8f1ff; color: #1f2937; border-bottom-left-radius: 4px; }
        .chat-meta { font-size: 12px; color: #8a94a6; margin: 4px 2px 0; }
        .teach-box { margin-top: 6px; font-size: 13px; }
        .takeover-bar { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 14px 20px; max-width: 820px; margin-bottom: 12px; }
        .takeover-bar p { margin: 0; }
        .takeover-bar.is-agent { border-left: 4px solid #2563eb; background: #f5f9ff; }
        .chat-reply { display: flex; gap: 10px; align-items: flex-end; padding: 12px; max-width: 820px; margin-top: 12px; }
        .chat-reply textarea { flex: 1; resize: vertical; }
        .teach-box summary { cursor: pointer; color: #c8102e; font-weight: 600; }
        .teach-form { display: flex; flex-direction: column; gap: 10px; margin-top: 8px; padding: 12px; border: 1px solid #e5e7eb; border-radius: 10px; min-width: 420px; }
        .teach-form .field { display: flex; flex-direction: column; gap: 4px; }
        .teach-form .field span { font-size: 12px; color: #6b7280; }
    </style>
@endpush
