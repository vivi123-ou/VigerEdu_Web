<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChatbotKnowledge;
use Illuminate\Http\JsonResponse;

/**
 * GET /api/v1/chatbot/knowledge — viger_chatbot đọc tri thức đã quản trị trên Admin.
 * Xác thực: middleware AuthenticateChatbot (Bearer token).
 * Trả về cùng định dạng data/faq.json của chatbot: {"version": "...", "items": [...]}.
 */
class ChatbotKnowledgeController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $items = ChatbotKnowledge::active()->get();

        return response()->json([
            // Chatbot dùng version để biết có thay đổi hay không
            'version' => optional(ChatbotKnowledge::max('updated_at'), fn ($t) => (string) $t).'#'.ChatbotKnowledge::count(),
            'items' => $items->map->toChatbotItem()->values(),
        ]);
    }
}
