<?php

namespace App\Http\Controllers\Crm\Api;

use App\Http\Controllers\Controller;
use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Models\Lead;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Làm gì:   POST /api/v1/chat-sessions — nhận phiên chat theo gói chat-session/2 (HOP_DONG_KET_NOI mục 2.3).
 *           Gửi nhiều lần cùng session_code => nối thêm tin nhắn mới; tin trùng seq bị bỏ qua (gửi lại an toàn).
 *           Gắn khách theo customer_code → SĐT → email; chưa có hồ sơ thì để "chưa gắn khách".
 *           KHÔNG tạo khách mới: khách chỉ vào CRM qua POST /leads (khi để lại liên hệ).
 * Ai gọi:   viger_chatbot sau mỗi lượt hỏi – đáp (token kênh chatbot, scope chat:write).
 * Dữ liệu:  ghi chat_sessions, chat_messages. Không ghi nội dung chat, SĐT, email vào log.
 */
class ChatSessionIntakeController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $channel = $request->attributes->get('crm_channel');

        $validator = Validator::make($request->all(), [
            'schema_version' => ['required', 'in:chat-session/2'],
            'event_id' => ['required', 'uuid'],
            'channel' => ['required', 'string'],
            'session_code' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9_-]+$/'],
            'started_at' => ['nullable', 'date'],
            'page_url' => ['nullable', 'string', 'max:500'],
            'customer_code' => ['nullable', 'string', 'max:40'],
            'contact' => ['nullable', 'array'],
            'needs_agent' => ['nullable', 'boolean'],   // true: khách xin gặp người thật; false: hết chờ, bot đã xin SĐT
            'contact.phone' => ['nullable', 'regex:/^\+?\d{9,15}$/'],
            'contact.email' => ['nullable', 'email', 'max:255'],
            'messages' => ['required', 'array', 'min:1', 'max:200'],
            'messages.*.seq' => ['required', 'integer', 'min:1'],
            'messages.*.role' => ['required', 'in:'.implode(',', array_keys(ChatMessage::ROLES))],
            'messages.*.text' => ['required', 'string', 'max:5000'],
            'messages.*.at' => ['required', 'date'],
        ]);

        // 422 chỉ ghi tên trường, không lặp lại giá trị (hợp đồng mục 1)
        if ($validator->fails()) {
            return response()->json([
                'message' => 'Dữ liệu không hợp lệ.',
                'errors' => array_fill_keys($validator->errors()->keys(), ['invalid']),
            ], 422);
        }

        if ($request->input('channel') !== $channel) {
            return response()->json(['message' => 'Token không thuộc kênh này.'], 403);
        }

        return DB::transaction(function () use ($request, $channel) {
            $session = ChatSession::firstOrCreate(
                ['channel' => $channel, 'session_code' => $request->input('session_code')],
                ['started_at' => $request->date('started_at') ?? now(), 'page_url' => $request->input('page_url')],
            );
            $created = $session->wasRecentlyCreated;
            $session = ChatSession::whereKey($session->id)->lockForUpdate()->first();

            // 1) Nối tin nhắn mới (bỏ qua seq đã có)
            $known = $session->messages()->whereNotNull('seq')->pluck('seq')->flip();
            $new = collect($request->input('messages'))
                ->unique('seq')
                ->reject(fn ($m) => $known->has((int) $m['seq']))
                ->map(fn ($m) => [
                    'chat_session_id' => $session->id,
                    'seq' => (int) $m['seq'],
                    'role' => $m['role'],
                    'text' => $m['text'],
                    'sent_at' => Carbon::parse($m['at']),
                ]);
            if ($new->isNotEmpty()) {
                ChatMessage::insert($new->values()->all());
            }

            // 2) Liên hệ: chỉ bổ sung, không ghi đè bằng giá trị rỗng
            $session->fill(array_filter([
                'contact_phone' => self::localPhone($request->input('contact.phone')),
                'contact_email' => $request->input('contact.email'),
                'page_url' => $session->page_url ? null : $request->input('page_url'),
            ]));
            $session->message_count = $session->messages()->count();
            $session->last_message_at = $session->messages()->max('sent_at') ?? $session->last_message_at;
            $session->save();

            // 3) Gắn khách
            if (! $session->lead_id && ($lead = Lead::findByCode($request->input('customer_code')))) {
                $session->update(['lead_id' => $lead->id]);
            }
            $session->linkLead();

            // 4) Hàng chờ tư vấn viên
            if ($request->boolean('needs_agent')) {
                $session->load('lead')->requestAgent();
            } elseif ($request->has('needs_agent') && $session->needs_agent_at) {
                $session->update(['needs_agent_at' => null]);
            }

            return response()->json([
                'session_code' => $session->session_code,
                'customer_code' => $session->lead?->code(),
                'received' => $new->count(),
                'message_count' => $session->message_count,
            ], $created ? 201 : 200);
        });
    }

    /** +84901234567 / 84901234567 / 0901234567 => 0901234567 (định dạng đang lưu trong leads) */
    private static function localPhone(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        return match (true) {
            $digits === '' => null,
            str_starts_with($digits, '84') => '0'.substr($digits, 2),
            default => $digits,
        };
    }
}
