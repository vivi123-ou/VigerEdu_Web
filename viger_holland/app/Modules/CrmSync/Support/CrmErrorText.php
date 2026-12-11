<?php

namespace App\Modules\CrmSync\Support;

/**
 * Làm gì:   Đổi lỗi CRM trả về (tên trường kỹ thuật như consent.agreed, contact.email) thành câu dễ hiểu cho người không làm IT,
 *           kèm cách xử lý. Mã kỹ thuật vẫn giữ ở cuối câu để người làm IT tra.
 * Ai gọi:   Trang "Kết nối CRM" (cột "Lỗi gần nhất" của hàng đợi).
 * Dữ liệu:  chỉ chuỗi lỗi lưu trong crm_outbox.last_error (không có dữ liệu cá nhân).
 */
final class CrmErrorText
{
    /** Phần đầu tên trường trong gói gửi CRM => tên dễ hiểu, cách xử lý. */
    private const PARTS = [
        'consent' => ['câu đồng ý của khách', 'kiểm tra câu đồng ý ở trang "Nội dung bài làm & email"'],
        'contact' => ['thông tin liên lạc (email, số điện thoại)', 'kiểm tra định dạng các ô liên lạc ở trang "Biểu mẫu thông tin"'],
        'guardian' => ['thông tin phụ huynh', 'kiểm tra các ô của phụ huynh ở trang "Biểu mẫu thông tin"'],
        'profile' => ['hồ sơ học sinh (họ tên, ngày sinh, trường…)', 'kiểm tra các ô hồ sơ ở trang "Biểu mẫu thông tin"'],
        'extra_fields' => ['các ô thêm trong biểu mẫu', 'kiểm tra các ô tự thêm ở trang "Biểu mẫu thông tin"'],
        'holland_result' => ['kết quả Holland', 'báo người phụ trách kỹ thuật'],
        'quiz' => ['bài làm của khách', 'báo người phụ trách kỹ thuật'],
        'events' => ['lịch sử thao tác của khách', 'báo người phụ trách kỹ thuật'],
        'utm' => ['nguồn quảng cáo', 'kiểm tra link quảng cáo có gắn utm đúng không'],
    ];

    /**
     * Một dòng ngắn cho bảng (ví dụ "Thiếu hoặc sai câu đồng ý của khách"); câu đầy đủ ở explain() (hiện khi rê chuột).
     */
    public static function short(?string $raw): ?string
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        if (! preg_match('/^CRM từ chối dữ liệu ở các trường: (.+?)\.?$/u', $raw, $m)) {
            return mb_strimwidth($raw, 0, 70, '…');
        }

        $parts = collect(array_map('trim', explode(',', $m[1])))
            ->map(fn (string $field) => self::PARTS[explode('.', $field)[0]][0] ?? null)->filter()->unique();

        return $parts->isEmpty() ? 'Dữ liệu chưa đúng mẫu CRM' : 'Thiếu hoặc sai '.$parts->implode(', ');
    }

    public static function explain(?string $raw): ?string
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        if (! preg_match('/^CRM từ chối dữ liệu ở các trường: (.+?)\.?$/u', $raw, $m)) {
            return $raw;
        }

        $fields = array_map('trim', explode(',', $m[1]));
        $parts = collect($fields)->map(fn (string $field) => self::PARTS[explode('.', $field)[0]] ?? null)->filter()->unique()->values();

        if ($parts->isEmpty()) {
            return 'CRM chưa nhận khách này vì dữ liệu chưa đúng mẫu. Cách xử lý: báo người phụ trách kỹ thuật. (Mã kỹ thuật: '.$m[1].')';
        }

        return 'CRM chưa nhận khách này vì thiếu hoặc sai '.$parts->pluck(0)->implode(', ').'. '
            .'Cách xử lý: '.$parts->pluck(1)->unique()->implode('; ').', rồi bấm "Gửi lại". (Mã kỹ thuật: '.$m[1].')';
    }
}
