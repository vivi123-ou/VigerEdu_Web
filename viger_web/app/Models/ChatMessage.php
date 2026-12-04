<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Làm gì:   Một tin nhắn trong phiên chat. role: user (khách) | assistant (bot) | agent (tư vấn viên nhắn từ CRM, seq = null).
 * Ai gọi:   ChatSessionIntakeController (ghi), view crm::chats.show (xem).
 * Dữ liệu:  chat_messages; (chat_session_id, seq) duy nhất nên gửi lại không tạo trùng.
 */
class ChatMessage extends Model
{
    public const ROLES = ['user' => 'Khách', 'assistant' => 'Bot', 'agent' => 'Tư vấn viên'];

    public $timestamps = false;

    protected $fillable = ['chat_session_id', 'seq', 'role', 'user_id', 'text', 'sent_at'];

    protected function casts(): array
    {
        return ['sent_at' => 'datetime', 'seq' => 'integer', 'user_id' => 'integer'];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(ChatSession::class, 'chat_session_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function roleLabel(): string
    {
        return self::ROLES[$this->role] ?? $this->role;
    }
}
