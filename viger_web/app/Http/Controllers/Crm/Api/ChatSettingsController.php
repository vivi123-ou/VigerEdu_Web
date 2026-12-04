<?php

namespace App\Http\Controllers\Crm\Api;

use App\Http\Controllers\Controller;
use App\Support\ChatWorkHours;
use Illuminate\Http\JsonResponse;

/**
 * Làm gì:   Cấu hình chat cho kênh chatbot: giờ tư vấn viên trực + ngày nghỉ (sửa ở Cấu hình CRM).
 * Ai gọi:   viger_chatbot, GET /api/v1/chat-settings (token scope chat:write), ~1 phút / lần.
 * Dữ liệu:  đọc crm_settings. Trả {work_hours: "T2-T6 08:00-17:30; ...", holidays: ["2027-01-01"], timezone}.
 */
class ChatSettingsController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json(ChatWorkHours::forChatbot());
    }
}
