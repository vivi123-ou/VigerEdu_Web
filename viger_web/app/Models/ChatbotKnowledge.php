<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Một mục tri thức của chatbot (câu hỏi thường gặp).
 * Định dạng gửi cho viger_chatbot giống data/faq.json: id, keywords, answer, suggestions.
 */
class ChatbotKnowledge extends Model
{
    protected $table = 'chatbot_knowledge';

    protected $fillable = ['code', 'title', 'keywords', 'answer', 'suggestions', 'is_active', 'sort_order', 'source_chat_message_id', 'updated_by'];

    protected function casts(): array
    {
        return [
            'keywords' => 'array',
            'suggestions' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (ChatbotKnowledge $item) {
            $item->keywords = static::normalizeKeywords($item->keywords ?? []);
            $item->suggestions = array_values(array_filter(array_map('trim', $item->suggestions ?? []), 'strlen'));

            if (blank($item->code)) {
                $item->code = Str::slug($item->title, '_') ?: 'faq_'.Str::lower(Str::random(6));
            }
        });
    }

    /**
     * Chatbot so khớp từ khóa trên câu đã bỏ dấu, chữ thường => lưu từ khóa cùng dạng.
     * Quản trị viên gõ "Học phí" vẫn thành "hoc phi".
     *
     * @param  array<int, string>  $keywords
     * @return list<string>
     */
    public static function normalizeKeywords(array $keywords): array
    {
        $clean = array_map(function ($keyword) {
            $keyword = Str::lower(Str::ascii(str_replace(['đ', 'Đ'], 'd', (string) $keyword)));
            $keyword = preg_replace('/[^a-z0-9@.+\s-]/', ' ', $keyword);

            return trim(preg_replace('/\s+/', ' ', $keyword));
        }, $keywords);

        return array_values(array_unique(array_filter($clean, 'strlen')));
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * title: chatbot dùng câu hỏi tiêu biểu như một từ khóa (khách hỏi đúng câu đó là khớp).
     *
     * @return array{id: string, title: string, keywords: list<string>, answer: string, suggestions: list<string>}
     */
    public function toChatbotItem(): array
    {
        return [
            'id' => $this->code,
            'title' => $this->title,
            'keywords' => array_values($this->keywords ?? []),
            'answer' => $this->answer,
            'suggestions' => array_values($this->suggestions ?? []),
        ];
    }
}
