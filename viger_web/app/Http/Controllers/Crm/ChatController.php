<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Models\ChatbotKnowledge;
use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Models\CrmAuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Làm gì:   Trang "Hội thoại chatbot": danh sách phiên chat khách đã nói với AI Chatbot, mở xem toàn bộ tin nhắn.
 *           Lọc: đã / chưa gắn khách, có để lại liên hệ; tìm trong nội dung chat.
 * Ai gọi:   route crm.chats.* (quyền chats.view), link từ hồ sơ khách.
 * Dữ liệu:  đọc chat_sessions, chat_messages theo ChatSession::visibleTo. Mở phiên => ghi audit log.
 *           "Dạy bot" (quyền chats.teach): tạo / bổ sung mục chatbot_knowledge từ một tin nhắn; chatbot tự nạp lại sau ≤ TTL.
 */
class ChatController extends Controller
{
    private const PER_PAGE = 20;

    public const FILTERS = ['all' => 'Tất cả', 'linked' => 'Đã gắn khách', 'contact' => 'Để lại liên hệ, chưa có hồ sơ', 'anonymous' => 'Ẩn danh'];

    public function index(Request $request)
    {
        $filter = array_key_exists((string) $request->query('filter'), self::FILTERS) ? $request->query('filter') : 'all';
        $q = trim((string) $request->query('q'));

        $base = ChatSession::visibleTo($request->user())
            ->when($q !== '', fn (Builder $b) => $b->whereHas('messages', fn (Builder $m) => $m->where('text', 'like', "%{$q}%")));

        $counts = [
            'all' => (clone $base)->count(),
            'linked' => (clone $base)->whereNotNull('lead_id')->count(),
            'contact' => (clone $base)->whereNull('lead_id')->where(fn ($w) => $w->whereNotNull('contact_phone')->orWhereNotNull('contact_email'))->count(),
            'anonymous' => (clone $base)->whereNull('lead_id')->whereNull('contact_phone')->whereNull('contact_email')->count(),
        ];

        $sessions = (clone $base)
            ->when($filter === 'linked', fn (Builder $b) => $b->whereNotNull('lead_id'))
            ->when($filter === 'contact', fn (Builder $b) => $b->whereNull('lead_id')->where(fn ($w) => $w->whereNotNull('contact_phone')->orWhereNotNull('contact_email')))
            ->when($filter === 'anonymous', fn (Builder $b) => $b->whereNull('lead_id')->whereNull('contact_phone')->whereNull('contact_email'))
            ->with('lead:id,full_name,phone,status')
            ->addSelect(['first_question' => ChatMessage::select('text')
                ->whereColumn('chat_session_id', 'chat_sessions.id')->where('role', 'user')->orderBy('seq')->limit(1)])
            ->orderByDesc('last_message_at')->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        // Hàng chờ: của mình + (quản lý) phiên đang chờ đã giao cho người khác, để giao lại
        $canAssign = $request->user()->crmCan('leads.assign');
        $waiting = ChatSession::visibleTo($request->user())
            ->whereNotNull('needs_agent_at')->whereNull('agent_id')
            ->where('needs_agent_at', '>', now()->subHours(ChatSession::WAITING_HOURS))
            ->unless($canAssign, fn (Builder $b) => $b->whereIn('id', ChatSession::waitingFor($request->user())->select('id')))
            ->with(['lead:id,full_name', 'assignee:id,full_name,username'])
            ->orderBy('needs_agent_at')->limit(20)->get();
        $staff = $canAssign
            ? User::where('active', true)->orderBy('full_name')->get()->filter->crmCan('chats.reply')->values()
            : collect();

        return view('crm::chats.index', compact('sessions', 'counts', 'filter', 'q', 'waiting', 'staff'));
    }

    public function show(Request $request, int $chatSession)
    {
        $session = ChatSession::visibleTo($request->user())->with(['lead', 'messages.author:id,full_name,username'])->find($chatSession);
        abort_unless($session, 403, 'Phiên chat này không thuộc phạm vi của bạn.');

        // Khách để lại SĐT trước khi CRM có hồ sơ: thử gắn lại mỗi lần mở
        if ($session->linkLead()) {
            $session->load('lead');
        }

        CrmAuditLog::record('chats.view', "Xem phiên chat {$session->session_code}.");

        $canTeach = $request->user()->crmCan('chats.teach');
        $session->loadMissing('agent:id,full_name,username');

        return view('crm::chats.show', [
            'session' => $session,
            'canReply' => $request->user()->crmCan('chats.reply'),
            'canTeach' => $canTeach,
            'drafts' => $canTeach ? $this->teachDrafts($session) : [],
            'knowledge' => $canTeach ? ChatbotKnowledge::orderBy('title')->get(['id', 'title']) : collect(),
            'taught' => ChatbotKnowledge::whereIn('source_chat_message_id', $session->messages->pluck('id'))
                ->get(['id', 'title', 'source_chat_message_id'])->keyBy('source_chat_message_id'),
        ]);
    }

    /** Khách đang chờ tư vấn viên (JSON) — layout CRM hỏi ~10 giây một lần để hiện ô báo + tiếng "ting". */
    public function waiting(Request $request)
    {
        $items = ChatSession::waitingFor($request->user())
            ->addSelect(['last_question' => ChatMessage::select('text')
                ->whereColumn('chat_session_id', 'chat_sessions.id')->where('role', 'user')->reorder('id', 'desc')->limit(1)])
            ->with('lead:id,full_name')->orderBy('needs_agent_at')->limit(10)->get();

        return response()->json([
            'count' => $items->count(),
            'items' => $items->map(fn (ChatSession $s) => [
                'id' => $s->id,
                'url' => route('crm.chats.show', $s->id),
                'who' => $s->lead?->full_name ?? 'Khách '.$s->session_code,
                'question' => Str::limit((string) $s->last_question, 90),
                'waited' => $s->needs_agent_at->diffForHumans(null, true),
            ]),
        ]);
    }

    /** Giao phiên cho một nhân viên (quyền leads.assign). Để trống = ai có quyền trả lời đều nhận được. */
    public function assign(Request $request, int $chatSession)
    {
        $session = $this->visibleSession($request, $chatSession);
        $data = $request->validate(['assigned_to' => ['nullable', 'integer', 'exists:users,id']]);
        $user = isset($data['assigned_to']) ? User::find($data['assigned_to']) : null;
        if ($user && ! $user->crmCan('chats.reply')) {
            return back()->withErrors(['assigned_to' => $user->full_name.' chưa có quyền trả lời khách.']);
        }
        $session->update(['assigned_to' => $user?->id]);
        CrmAuditLog::record('chats.assign', "Giao phiên chat {$session->session_code} cho ".($user?->full_name ?? 'mọi người').'.');

        return back()->with('success', $user ? "Đã giao phiên cho {$user->full_name}." : 'Phiên không giao riêng cho ai.');
    }

    /** Tiếp quản: bot ngừng trả lời phiên này, tin của khách chờ tư vấn viên. */
    public function takeover(Request $request, int $chatSession)
    {
        $session = $this->visibleSession($request, $chatSession);
        if ($session->isTakenOver() && $session->agent_id !== $request->user()->id) {
            return back()->withErrors(['takeover' => 'Phiên này đang do '.($session->agent?->full_name ?: 'tư vấn viên khác').' trả lời.']);
        }
        $session->takeOver($request->user());
        CrmAuditLog::record('chats.takeover', "Tiếp quản phiên chat {$session->session_code}.");

        return redirect()->route('crm.chats.show', $session->id)->with('success', 'Bạn đang trả lời khách thay bot. Nhớ bấm "Trả lại cho bot" khi xong.');
    }

    public function release(Request $request, int $chatSession)
    {
        $session = $this->visibleSession($request, $chatSession);
        if ($session->agent_id) {
            $session->release();
            CrmAuditLog::record('chats.release', "Trả phiên chat {$session->session_code} lại cho bot.");
        }

        return redirect()->route('crm.chats.show', $session->id)->with('success', 'Bot đã trả lời lại phiên này.');
    }

    /** Nhắn cho khách (tự tiếp quản nếu phiên đang ở bot). Gọi bằng fetch => trả JSON; form thường => quay lại trang. */
    public function reply(Request $request, int $chatSession)
    {
        $session = $this->visibleSession($request, $chatSession);
        $data = $request->validate(['text' => ['required', 'string', 'max:2000']], [], ['text' => 'tin nhắn']);

        if ($session->isTakenOver() && $session->agent_id !== $request->user()->id) {
            $error = 'Phiên này đang do '.($session->agent?->full_name ?: 'tư vấn viên khác').' trả lời.';

            return $request->expectsJson() ? response()->json(['message' => $error], 409) : back()->withErrors(['text' => $error]);
        }

        $message = $session->addAgentMessage($request->user(), trim($data['text']));

        return $request->expectsJson()
            ? response()->json(['message' => $this->messageJson($message->setRelation('author', $request->user()))], 201)
            : redirect()->route('crm.chats.show', $session->id);
    }

    /** Tin mới sau after_id cho trang xem phiên (tự cập nhật vài giây một lần) + trạng thái tiếp quản. */
    public function feed(Request $request, int $chatSession)
    {
        $session = $this->visibleSession($request, $chatSession);
        $messages = $session->messages()->with('author:id,full_name,username')
            ->where('id', '>', max(0, (int) $request->query('after_id')))->reorder('id')->limit(100)->get();

        return response()->json([
            'taken_over' => $session->isTakenOver(),
            'agent_id' => $session->isTakenOver() ? $session->agent_id : null,
            'messages' => $messages->map(fn (ChatMessage $m) => $this->messageJson($m)),
        ]);
    }

    private function visibleSession(Request $request, int $id): ChatSession
    {
        $session = ChatSession::visibleTo($request->user())->with('agent:id,full_name,username')->find($id);
        abort_unless($session, 403, 'Phiên chat này không thuộc phạm vi của bạn.');

        return $session;
    }

    /** @return array{id: int, role: string, label: string, text: string, at: string} */
    private function messageJson(ChatMessage $m): array
    {
        $label = $m->role === 'agent' && $m->author ? $m->author->displayName() : $m->roleLabel();

        return ['id' => $m->id, 'role' => $m->role, 'label' => $label, 'text' => $m->text, 'at' => $m->sent_at->format('H:i d/m/Y')];
    }

    /** Tạo mục tri thức mới, hoặc bổ sung từ khóa / thay câu trả lời cho mục có sẵn, từ một tin nhắn của phiên. */
    public function teach(Request $request, int $chatSession, int $message)
    {
        $session = ChatSession::visibleTo($request->user())->find($chatSession);
        abort_unless($session, 403, 'Phiên chat này không thuộc phạm vi của bạn.');
        $msg = $session->messages()->findOrFail($message);

        $data = $request->validate([
            'knowledge_id' => ['nullable', 'integer', 'exists:chatbot_knowledge,id'],
            'title' => ['required_without:knowledge_id', 'nullable', 'string', 'max:255'],
            'keywords' => ['required', 'string', 'max:1000'],
            'answer' => ['required_without:knowledge_id', 'nullable', 'string', 'max:3000'],
            'is_active' => ['boolean'],
        ], [], ['title' => 'câu hỏi tiêu biểu', 'keywords' => 'từ khóa', 'answer' => 'câu trả lời']);

        $keywords = ChatbotKnowledge::normalizeKeywords(explode(',', $data['keywords']));
        if ($keywords === []) {
            return back()->withErrors(['keywords' => 'Cần ít nhất một từ khóa.'])->withInput();
        }

        if ($item = isset($data['knowledge_id']) ? ChatbotKnowledge::find($data['knowledge_id']) : null) {
            $item->keywords = array_merge($item->keywords ?? [], $keywords);
            if (filled($data['answer'] ?? null)) {
                $item->answer = $data['answer'];
            }
            $verb = 'Bổ sung';
        } else {
            $item = new ChatbotKnowledge([
                'title' => $data['title'],
                'keywords' => $keywords,
                'answer' => $data['answer'],
                'sort_order' => (int) ChatbotKnowledge::max('sort_order') + 1,
            ]);
            $verb = 'Tạo';
        }
        $item->is_active = $request->boolean('is_active', true);
        $item->source_chat_message_id = $msg->id;
        $item->updated_by = $request->user()->id;
        $item->save();

        CrmAuditLog::record('chats.teach', "{$verb} mục tri thức chatbot \"{$item->code}\" từ phiên chat {$session->session_code}.");

        return redirect()->route('crm.chats.show', $session->id)
            ->with('success', "{$verb} mục tri thức \"{$item->title}\". Chatbot sẽ dùng sau khoảng 1 phút.");
    }

    /**
     * Gợi ý sẵn cho form "Dạy bot" ở mỗi câu trả lời của bot: câu khách hỏi ngay trước đó + câu bot đã trả lời.
     *
     * @return array<int, array{question: string, keywords: string, answer: string}>
     */
    private function teachDrafts(ChatSession $session): array
    {
        $drafts = [];
        $question = null;
        foreach ($session->messages as $m) {
            if ($m->role === 'user') {
                $question = $m->text;

                continue;
            }
            if ($question !== null) {
                $drafts[$m->id] = [
                    'question' => mb_substr($question, 0, 255),
                    'keywords' => implode(', ', ChatbotKnowledge::normalizeKeywords([mb_substr($question, 0, 120)])),
                    'answer' => $m->text,
                ];
            }
        }

        return $drafts;
    }
}
