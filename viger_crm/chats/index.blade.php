@extends('crm::layouts.app')

@section('title', 'Hội thoại chatbot')

@use('App\Http\Controllers\Crm\ChatController')

@php
    $filterUrl = fn ($f) => route('crm.chats.index', array_filter(['filter' => $f === 'all' ? null : $f, 'q' => $q !== '' ? $q : null]));
@endphp

@section('content')
    <div class="page-head">
        <div>
            <h1>Hội thoại chatbot</h1>
            <p class="muted">Các cuộc trò chuyện của khách với AI Chatbot trên website</p>
        </div>
    </div>

    <p class="page-help">
        <span>?</span>
        Mọi phiên chat đều được lưu, kể cả khi khách không để lại liên hệ. Phiên có số điện thoại / email trùng hồ sơ khách sẽ tự gắn vào hồ sơ đó.
        Đọc các câu khách hỏi mà bot trả lời chưa tốt để bổ sung tri thức cho bot (Admin → Tri thức Chatbot).
    </p>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    @if ($waiting->isNotEmpty())
        <section class="card waiting-queue">
            <h2>Khách đang chờ tư vấn viên <span class="badge badge-amber">{{ $waiting->count() }}</span></h2>
            <p class="muted">Khách đã xin gặp người thật. Sau 3 phút chưa ai nhận, bot sẽ xin số điện thoại để gọi lại.</p>
            <table class="table">
                <tbody>
                    @foreach ($waiting as $w)
                        <tr>
                            <td>
                                <a href="{{ route('crm.chats.show', $w->id) }}" class="link-strong">{{ $w->lead?->full_name ?? 'Khách '.$w->session_code }}</a>
                                <p class="muted">Chờ từ {{ $w->needs_agent_at->format('H:i') }} ({{ $w->needs_agent_at->diffForHumans() }})</p>
                            </td>
                            <td>
                                @if ($staff->isNotEmpty())
                                    <form method="POST" action="{{ route('crm.chats.assign', $w->id) }}" class="inline-form">
                                        @csrf
                                        <select name="assigned_to" onchange="this.form.submit()" aria-label="Giao cho">
                                            <option value="">Ai rảnh nhận</option>
                                            @foreach ($staff as $u)
                                                <option value="{{ $u->id }}" @selected($w->assigned_to === $u->id)>{{ $u->displayName() }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                @else
                                    <span class="muted">{{ $w->assignee ? 'Giao cho '.$w->assignee->displayName() : 'Ai rảnh nhận' }}</span>
                                @endif
                            </td>
                            <td class="text-right">
                                <a href="{{ route('crm.chats.show', $w->id) }}" class="btn btn-primary">Mở và tiếp quản</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @endif

    <section class="card card-flush">
        <nav class="tabs" aria-label="Lọc phiên chat">
            @foreach (ChatController::FILTERS as $key => $label)
                <a href="{{ $filterUrl($key) }}" class="tab {{ $filter === $key ? 'is-active' : '' }}" @if ($filter === $key) aria-current="page" @endif>
                    {{ $label }} <span class="tab-count">{{ number_format($counts[$key]) }}</span>
                </a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('crm.chats.index') }}" class="toolbar toolbar-row">
            @if ($filter !== 'all')<input type="hidden" name="filter" value="{{ $filter }}">@endif
            <div class="input-search">
                <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input type="search" name="q" value="{{ $q }}" placeholder="Tìm trong nội dung chat (VD: học phí, Ausbildung)...">
            </div>
            @if ($q !== '')
                <a href="{{ $filterUrl($filter) }}" class="btn btn-ghost">Xoá tìm</a>
            @endif
        </form>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Câu hỏi đầu tiên</th>
                        <th>Khách</th>
                        <th>Số tin</th>
                        <th>Lần cuối</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sessions as $s)
                        <tr>
                            <td style="white-space: normal">
                                <a href="{{ route('crm.chats.show', $s->id) }}" class="link-strong">{{ \Illuminate\Support\Str::limit($s->first_question ?? '(chưa có câu hỏi)', 90) }}</a>
                                <p class="muted">Phiên {{ $s->session_code }} @if ($s->isTakenOver())<span class="badge badge-blue">Tư vấn viên đang trả lời</span>@elseif ($s->needs_agent_at)<span class="badge badge-amber">Đang chờ tư vấn viên</span>@endif</p>
                            </td>
                            <td>
                                @if ($s->lead)
                                    <a href="{{ route('crm.leads.show', $s->lead_id) }}" class="link">{{ $s->lead->full_name }}</a>
                                    <span class="badge {{ $s->lead->statusBadge() }}">{{ $s->lead->statusLabel() }}</span>
                                @elseif ($s->contact_phone || $s->contact_email)
                                    <span class="badge badge-amber">Có liên hệ, chưa có hồ sơ</span>
                                @else
                                    <span class="muted">Ẩn danh</span>
                                @endif
                            </td>
                            <td>{{ $s->message_count }}</td>
                            <td><span title="{{ $s->last_message_at?->format('H:i d/m/Y') }}">{{ $s->last_message_at?->diffForHumans() ?? '—' }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">
                                <div class="empty">
                                    <svg viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                                    <p>Chưa có phiên chat nào{{ $q !== '' || $filter !== 'all' ? ' khớp bộ lọc' : '' }}.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($sessions->hasPages())
            <div class="card-foot">
                <span class="muted">Hiển thị {{ $sessions->firstItem() }}–{{ $sessions->lastItem() }} / {{ $sessions->total() }}</span>
                {{ $sessions->onEachSide(1)->links('crm::partials.pagination') }}
            </div>
        @endif
    </section>
@endsection

@push('styles')
    <style>
        .waiting-queue { border-left: 4px solid #c8102e; margin-bottom: 16px; padding: 16px 20px; }
        .waiting-queue h2 { font-size: 16px; margin: 0 0 4px; }
        .waiting-queue .table td { vertical-align: middle; }
        .waiting-queue .muted { margin: 2px 0 0; font-size: 12px; }
    </style>
@endpush
