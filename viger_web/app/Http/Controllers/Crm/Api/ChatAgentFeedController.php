<?php

namespace App\Http\Controllers\Crm\Api;

use App\Http\Controllers\Controller;
use App\Models\ChatSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Làm gì:   Cho kênh chat (viger_chatbot) biết phiên đang do bot hay tư vấn viên trả lời, và tin tư vấn viên mới.
 * Ai gọi:   viger_chatbot, GET /api/v1/chat-sessions/{session_code}/agent?after_id=N (token scope chat:write).
 * Dữ liệu:  chỉ đọc chat_sessions + tin role=agent. Không trả SĐT / email / tên khách.
 *           Trả về: {mode: bot|agent, agent: tên hiển thị|null, messages: [{id, text, at}]}.
 *           Phiên chưa có trên CRM => mode bot, không có tin.
 */
class ChatAgentFeedController extends Controller
{
    public function show(Request $request, string $sessionCode): JsonResponse
    {
        $afterId = max(0, (int) $request->query('after_id'));

        $session = ChatSession::where('channel', $request->attributes->get('crm_channel'))
            ->where('session_code', $sessionCode)->with('agent:id,full_name,username')->first();

        if (! $session) {
            return response()->json(['mode' => 'bot', 'agent' => null, 'messages' => []]);
        }

        $takenOver = $session->isTakenOver();
        if ($session->agent_id && ! $takenOver) {
            $session->release(); // tư vấn viên quên trả lại => tự về bot
        }

        $messages = $session->messages()->where('role', 'agent')->where('id', '>', $afterId)
            ->reorder('id')->limit(50)->get(['id', 'text', 'sent_at'])
            ->map(fn ($m) => ['id' => $m->id, 'text' => $m->text, 'at' => $m->sent_at->toIso8601String()]);

        return response()->json([
            'mode' => $takenOver ? 'agent' : 'bot',
            'agent' => $takenOver ? self::displayName($session->agent) : null,
            'messages' => $messages,
        ]);
    }

    /** Khách chỉ thấy tên gọi (chữ cuối của họ tên), ví dụ "Lan". */
    public static function displayName($user): ?string
    {
        $name = trim((string) $user?->displayName());

        return $name === '' ? null : last(preg_split('/\s+/u', $name));
    }
}
