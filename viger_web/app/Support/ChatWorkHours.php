<?php

namespace App\Support;

use App\Models\CrmSetting;
use Illuminate\Support\Carbon;

/**
 * Làm gì:   Giờ tư vấn viên trực chat (sửa ở Cấu hình CRM). Ngoài giờ / ngày nghỉ, chatbot không đưa khách vào hàng chờ
 *           mà xin SĐT ngay.
 * Ai gọi:   SettingController (form 7 ngày), Api\ChatSettingsController (viger_chatbot đọc ~1 phút / lần).
 * Dữ liệu:  crm_settings: chat_work_hours = chuỗi "T2-T6 08:00-17:30; T7 08:00-12:00" (cùng định dạng
 *           CHATBOT_WORK_HOURS của chatbot), chat_holidays = các ngày Y-m-d cách nhau bằng dấu phẩy.
 */
final class ChatWorkHours
{
    public const DAYS = ['T2' => 'Thứ 2', 'T3' => 'Thứ 3', 'T4' => 'Thứ 4', 'T5' => 'Thứ 5', 'T6' => 'Thứ 6', 'T7' => 'Thứ 7', 'CN' => 'Chủ nhật'];

    private const PART = '/^(T[2-7]|CN)(?:-(T[2-7]|CN))?\s+(\d{2}:\d{2})-(\d{2}:\d{2})$/';

    /**
     * Chuỗi cấu hình => từng ngày: ['T2' => [['08:00','12:00'], ['13:30','17:30']], 'CN' => [], ...].
     *
     * @return array<string, list<array{0: string, 1: string}>>
     */
    public static function toDays(?string $spec): array
    {
        $keys = array_keys(self::DAYS);
        $days = array_fill_keys($keys, []);
        foreach (array_filter(array_map('trim', explode(';', (string) $spec))) as $part) {
            if (! preg_match(self::PART, $part, $m)) {
                continue;
            }
            $from = array_search($m[1], $keys, true);
            $to = array_search($m[2] !== '' ? $m[2] : $m[1], $keys, true);
            for ($i = $from; $i <= $to; $i++) {
                $days[$keys[$i]][] = [$m[3], $m[4]];
            }
        }

        return $days;
    }

    /**
     * Form 7 ngày => chuỗi cấu hình. Ngày tắt / không có khoảng giờ bị bỏ qua.
     *
     * @param  array<string, array{on?: mixed, ranges?: list<array{0?: ?string, 1?: ?string}>}>  $form
     */
    public static function fromForm(array $form): string
    {
        $parts = [];
        foreach (array_keys(self::DAYS) as $day) {
            if (empty($form[$day]['on'])) {
                continue;
            }
            foreach ($form[$day]['ranges'] ?? [] as $range) {
                if (filled($range[0] ?? null) && filled($range[1] ?? null)) {
                    $parts[] = "{$day} {$range[0]}-{$range[1]}";
                }
            }
        }

        return implode('; ', $parts);
    }

    /** "2027-01-01, 2027-02-16" <= nhiều dòng / dấu phẩy, bỏ ngày sai, sắp xếp, bỏ trùng. */
    public static function normalizeHolidays(?string $text): string
    {
        $dates = collect(preg_split('/[\s,;]+/', (string) $text, -1, PREG_SPLIT_NO_EMPTY))
            ->map(function (string $d) {
                foreach (['Y-m-d', 'd/m/Y', 'j/n/Y'] as $format) {
                    $date = \DateTime::createFromFormat('!'.$format, $d);
                    if ($date && $date->format($format) === $d) {
                        return $date->format('Y-m-d');
                    }
                }

                return null;
            })
            ->filter()->unique()->sort()->values();

        return $dates->implode(', ');
    }

    /** @return array{work_hours: string, holidays: list<string>, timezone: string} */
    public static function forChatbot(): array
    {
        // Ngày nghỉ đã qua không cần gửi
        $holidays = collect(explode(',', (string) CrmSetting::get('chat_holidays')))
            ->map(fn ($d) => trim($d))->filter()
            ->filter(fn ($d) => $d >= Carbon::today('Asia/Ho_Chi_Minh')->toDateString())->values()->all();

        return [
            'work_hours' => (string) CrmSetting::get('chat_work_hours'),
            'holidays' => $holidays,
            'timezone' => 'Asia/Ho_Chi_Minh',
        ];
    }
}
