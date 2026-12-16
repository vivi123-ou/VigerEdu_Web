<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Làm gì:   Các nút gợi ý hiện ngay khi khách mở khung chat (trước câu hỏi đầu tiên).
 * Ai gọi:   Admin > Tri thức Chatbot (nút "Nút gợi ý mở đầu"); partials/chatbot.blade.php.
 * Dữ liệu:  settings: chatbot_chips_vi, chatbot_chips_en (JSON). Chưa lưu / để trống => lang/{locale}/chatbot.php 'chips'.
 */
final class ChatbotChips
{
    public const MAX = 3;

    /** @return list<string> nút hiển thị cho ngôn ngữ đang chọn */
    public static function for(string $locale): array
    {
        return self::saved($locale) ?: self::defaults($locale);
    }

    /** @return list<string> */
    public static function saved(string $locale): array
    {
        $value = json_decode((string) Setting::get(self::key($locale)), true);

        return is_array($value) ? self::clean($value) : [];
    }

    /** @return list<string> */
    public static function defaults(string $locale): array
    {
        $chips = trans('chatbot.chips', [], $locale);

        return is_array($chips) ? self::clean($chips) : [];
    }

    /** @param array<int, mixed> $chips */
    public static function save(string $locale, array $chips): void
    {
        Setting::set(self::key($locale), self::clean($chips), 'chatbot', 'json', 'Nút gợi ý mở đầu chatbot (' . $locale . ')');
    }

    /**
     * @param  array<int, mixed>  $chips
     * @return list<string>
     */
    private static function clean(array $chips): array
    {
        $chips = array_map(fn($c) => trim((string) $c), $chips);

        return array_slice(array_values(array_unique(array_filter($chips, 'strlen'))), 0, self::MAX);
    }

    private static function key(string $locale): string
    {
        return 'chatbot_chips_' . ($locale === 'en' ? 'en' : 'vi');
    }
}
