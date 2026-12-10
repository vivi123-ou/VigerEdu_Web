<?php

namespace Tests\Unit\Support;

use App\Modules\CrmSync\Support\CrmErrorText;
use PHPUnit\Framework\TestCase;

/**
 * Cột "Lỗi gần nhất" ở trang "Kết nối CRM": một dòng ngắn dễ hiểu trong bảng, câu đầy đủ kèm cách xử lý khi rê chuột.
 */
class CrmErrorTextTest extends TestCase
{
    public function test_rejected_fields_become_a_short_line_and_a_full_explanation(): void
    {
        $raw = 'CRM từ chối dữ liệu ở các trường: consent.agreed, consent.text.';

        $this->assertSame('Thiếu hoặc sai câu đồng ý của khách', CrmErrorText::short($raw));
        $this->assertStringContainsString('Cách xử lý: kiểm tra câu đồng ý', (string) CrmErrorText::explain($raw));
        $this->assertStringContainsString('(Mã kỹ thuật: consent.agreed, consent.text)', (string) CrmErrorText::explain($raw));
    }

    public function test_unknown_fields_and_other_errors_stay_short(): void
    {
        $this->assertSame('Dữ liệu chưa đúng mẫu CRM', CrmErrorText::short('CRM từ chối dữ liệu ở các trường: abc.xyz'));
        $this->assertSame(70, mb_strlen((string) CrmErrorText::short(str_repeat('Lỗi kết nối máy chủ CRM ', 10))));
        $this->assertNull(CrmErrorText::short(null));
        $this->assertNull(CrmErrorText::short(''));
    }
}
