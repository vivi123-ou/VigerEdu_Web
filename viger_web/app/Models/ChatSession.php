<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Làm gì:   Một phiên chat của khách trên kênh (chatbot website), nhận qua POST /api/v1/chat-sessions.
 * Ai gọi:   ChatSessionIntakeController (ghi), ChatController + hồ sơ khách (xem).
 * Dữ liệu:  chat_sessions + chat_messages. Gắn khách (lead_id) theo customer_code / SĐT / email;
 *           chưa có hồ sơ thì giữ SĐT / email để gắn khi CRM nhận khách sau (linkLead).
 */
class ChatSession extends Model
{
    protected $fillable = ['channel', 'session_code', 'lead_id', 'contact_phone', 'contact_email', 'page_url',
        'message_count', 'started_at', 'last_message_at', 'agent_id', 'agent_active_at', 'needs_agent_at', 'assigned_to'];

    /** Khách chờ quá lâu (thường đã rời trang) thì thôi hiện trong hàng chờ. */
    public const WAITING_HOURS = 2;

    /** Tư vấn viên tiếp quản mà quá ngần này phút không nhắn gì => phiên tự về bot (khách không bị bỏ rơi). */
    public const AGENT_IDLE_MINUTES = 15;

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'last_message_at' => 'datetime',
            'agent_active_at' => 'datetime',
            'needs_agent_at' => 'datetime',
            'message_count' => 'integer',
        ];
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function messages(): HasMany
    {
        // Tin của tư vấn viên không có seq => xếp theo thời điểm, rồi id
        return $this->hasMany(ChatMessage::class)->orderBy('sent_at')->orderBy('id');
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    /** Đang có tư vấn viên tiếp quản (chưa trả lại bot và chưa quá AGENT_IDLE_MINUTES). */
    public function isTakenOver(): bool
    {
        return $this->agent_id !== null
            && $this->agent_active_at?->gt(now()->subMinutes(self::AGENT_IDLE_MINUTES));
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * Hàng chờ của một nhân viên: khách xin gặp người thật, chưa ai tiếp quản, trong WAITING_HOURS giờ,
     * phiên trong phạm vi xem, và chưa giao ai hoặc giao cho chính người này. Cần quyền chats.reply.
     */
    public function scopeWaitingFor(Builder $query, User $user): Builder
    {
        if (! $user->crmCan('chats.reply')) {
            return $query->whereRaw('1 = 0');
        }

        return $query->visibleTo($user)
            ->whereNotNull('needs_agent_at')->whereNull('agent_id')
            ->where('needs_agent_at', '>', now()->subHours(self::WAITING_HOURS))
            ->where(fn (Builder $q) => $q->whereNull('assigned_to')->orWhere('assigned_to', $user->id));
    }

    /** Khách xin gặp người thật: vào hàng chờ, giao cho người phụ trách khách (nếu đã gắn khách). */
    public function requestAgent(): void
    {
        if ($this->needs_agent_at || $this->isTakenOver()) {
            return;
        }
        $this->needs_agent_at = now();
        $this->assigned_to ??= $this->lead?->assigned_to;
        $this->save();
    }

    public function takeOver(User $user): void
    {
        $this->update(['agent_id' => $user->id, 'agent_active_at' => now(), 'needs_agent_at' => null]);
    }

    public function release(): void
    {
        $this->update(['agent_id' => null, 'agent_active_at' => null]);
    }

    /** Tin tư vấn viên nhắn cho khách; khung chat website nhận qua chatbot (GET /chat-sessions/{code}/agent). */
    public function addAgentMessage(User $user, string $text): ChatMessage
    {
        $message = $this->messages()->create([
            'role' => 'agent', 'user_id' => $user->id, 'text' => $text, 'sent_at' => now(),
        ]);
        $this->update([
            'agent_id' => $user->id, 'agent_active_at' => now(), 'last_message_at' => now(),
            'message_count' => $this->message_count + 1,
        ]);

        return $message;
    }

    /**
     * Phạm vi xem: phiên đã gắn khách theo phạm vi khách của người xem; phiên chưa gắn ai có quyền chats.view đều xem.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if (! $user->crmCan('chats.view')) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(fn (Builder $q) => $q
            ->whereNull('lead_id')
            ->orWhereHas('lead', fn (Builder $l) => $l->visibleTo($user, aggregate: true)));
    }

    /** Gắn khách nếu chưa gắn: SĐT (0… / +84…) rồi email. Trả về true nếu vừa gắn. */
    public function linkLead(): bool
    {
        if ($this->lead_id || (! $this->contact_phone && ! $this->contact_email)) {
            return false;
        }

        $lead = $this->contact_phone
            ? Lead::whereIn('phone', [$this->contact_phone, '+84'.substr($this->contact_phone, 1)])->first()
            : null;
        $lead ??= $this->contact_email ? Lead::where('email', $this->contact_email)->first() : null;

        if (! $lead) {
            return false;
        }

        $this->update(['lead_id' => $lead->id]);
        $lead->log('Gắn phiên chat AI Chatbot '.$this->session_code.' ('.$this->message_count.' tin nhắn).', 'system', null);

        return true;
    }

    public function channelLabel(): string
    {
        return Lead::SOURCES[$this->channel] ?? $this->channel;
    }
}
