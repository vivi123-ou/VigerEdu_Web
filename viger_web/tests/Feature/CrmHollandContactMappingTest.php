<?php

namespace Tests\Feature;

use App\Models\Lead;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Holland gửi học sinh ở contact, phụ huynh ở guardian (hợp đồng 2.1); hồ sơ CRM coi phụ huynh là liên hệ chính.
 * CRM phải đưa SĐT phụ huynh vào ô SĐT liên hệ, thông tin học sinh vào nhóm "Thông tin học sinh" (sửa 10/12/2026).
 */
class CrmHollandContactMappingTest extends TestCase
{
    use RefreshDatabase;

    private const CRM = 'http://crm.viger.test';

    private const TOKEN = 'token-holland-test';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'app.crm_domain' => 'crm.viger.test',
            'crm.api_channels.2.token_hash' => hash('sha256', self::TOKEN),
        ]);
    }

    /** Gói lead/2 giống Holland gửi thật: học sinh không điền SĐT, phụ huynh có SĐT. */
    private function send(array $override = [], array $forget = []): TestResponse
    {
        $payload = array_replace_recursive([
            'schema_version' => 'lead/2',
            'event_id' => (string) Str::uuid(),
            'channel' => 'holland',
            'consent' => ['agreed' => true, 'text' => 'Đồng ý'],
            'contact' => ['full_name' => 'Nguyễn Học Sinh', 'email' => 'hs@example.com', 'role' => 'PH',
                'birth_date' => '2008-06-08', 'birth_year' => 2008, 'province' => 'TP. Hồ Chí Minh'],
            'guardian' => ['phone' => '+84912345678'],
            'profile' => ['current_school' => 'THPT Lê Quý Đôn', 'current_level' => 'Lớp 12'],
        ], $override);
        foreach ($forget as $path) {
            data_forget($payload, $path);
        }

        return $this->postJson(self::CRM.'/api/v1/leads', $payload, ['X-Api-Token' => self::TOKEN]);
    }

    public function test_parent_phone_becomes_main_contact_and_student_goes_to_student_section(): void
    {
        $this->send()->assertCreated();

        $lead = Lead::sole();
        $this->assertSame('0912345678', $lead->phone);
        $this->assertSame('Phụ huynh của Nguyễn Học Sinh', $lead->full_name);
        $this->assertSame('Nguyễn Học Sinh', $lead->student_name);
        $this->assertSame('2008-06-08', $lead->student_dob->format('Y-m-d'));
        $this->assertSame('THPT Lê Quý Đôn', $lead->student_school);
        $this->assertSame('Đang học THPT', $lead->education_level);
        $this->assertSame('TP. Hồ Chí Minh', $lead->address);
        $this->assertSame('hs@example.com', $lead->email);
    }

    public function test_guardian_name_is_used_and_student_phone_is_kept_in_history(): void
    {
        $this->send(['guardian' => ['full_name' => 'Trần Phụ Huynh'], 'contact' => ['phone' => '+84987654321']])->assertCreated();

        $lead = Lead::sole();
        $this->assertSame('Trần Phụ Huynh', $lead->full_name);
        $this->assertSame('0912345678', $lead->phone);
        $this->assertTrue($lead->activities()->where('content', 'like', '%học sinh: 0987654321%')->exists());
    }

    public function test_student_without_parent_phone_is_the_contact(): void
    {
        $this->send(['contact' => ['phone' => '+84987654321', 'role' => 'HS']], ['guardian'])->assertCreated();

        $lead = Lead::sole();
        $this->assertSame('0987654321', $lead->phone);
        $this->assertSame('Nguyễn Học Sinh', $lead->full_name);
        $this->assertSame('Học sinh tự liên hệ', $lead->relationship);
        $this->assertSame('Nguyễn Học Sinh', $lead->student_name);
        $this->assertFalse($lead->activities()->where('content', 'like', '%của học sinh%')->exists());
    }

    public function test_returning_customer_matches_by_parent_phone_and_only_fills_empty_fields(): void
    {
        $this->send()->assertCreated();
        Lead::sole()->update(['student_school' => 'Trường tư vấn viên đã sửa', 'education_level' => null]);

        $this->send(['contact' => ['email' => 'khac@example.com'], 'profile' => ['current_school' => 'Trường mới', 'current_level' => 'Tốt nghiệp ĐH']])
            ->assertOk()->assertJson(['is_new' => false]);

        $lead = Lead::sole();
        $this->assertSame('Trường tư vấn viên đã sửa', $lead->student_school);
        $this->assertSame('Đại học', $lead->education_level);
        $this->assertSame('hs@example.com', $lead->email);
    }

    public function test_returning_customer_matches_by_student_phone(): void
    {
        $this->send(['contact' => ['phone' => '+84987654321', 'role' => 'HS']], ['guardian'])->assertCreated();

        $this->send(['contact' => ['phone' => '+84987654321', 'email' => 'khac@example.com']], ['guardian'])
            ->assertOk()->assertJson(['is_new' => false]);
        $this->assertSame(1, Lead::count());
    }

    public function test_placeholder_phone_is_replaced_when_parent_phone_arrives_later(): void
    {
        $this->send([], ['guardian'])->assertCreated();
        $this->assertStringStartsWith('chua-co-sdt-', Lead::sole()->phone);

        $this->send()->assertOk();

        $this->assertSame('0912345678', Lead::sole()->phone);
    }

    public function test_bad_parent_phone_or_birth_date_is_rejected_without_echoing_values(): void
    {
        $this->send(['guardian' => ['phone' => 'abc'], 'contact' => ['birth_date' => '08/06/2008']])
            ->assertUnprocessable()
            ->assertJsonPath('errors', ['contact.birth_date' => ['invalid'], 'guardian.phone' => ['invalid']]);
    }
}
