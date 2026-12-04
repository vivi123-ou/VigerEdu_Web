<?php

namespace Tests\Feature;

use App\Models\CrmSetting;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Khách "Test" (hợp đồng kết nối 3.3, Thầy yêu cầu 04/12/2026): khách làm bài Holland tại văn phòng bằng tài khoản nhân viên.
 * CRM gắn nhãn Test, không tự chia; quản trị viên chọn "Giữ làm khách thật" hoặc xoá.
 */
class CrmHollandTestLeadTest extends TestCase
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

    private function hollandLead(array $override = []): array
    {
        return array_replace_recursive([
            'schema_version' => 'lead/2',
            'event_id' => (string) Str::uuid(),
            'channel' => 'holland',
            'is_test' => true,
            'consent' => ['agreed' => true, 'text' => 'Đồng ý'],
            'contact' => ['email' => 'vanphong@example.com', 'phone' => '0901222333', 'full_name' => 'Khách văn phòng'],
            'holland_result' => ['schema_version' => 'holland-result/3', 'scores' => ['R' => 2, 'I' => 4.5, 'A' => 4, 'S' => 3, 'E' => 2, 'C' => 1.5], 'code_full' => 'IAS'],
        ], $override);
    }

    private function admin(): User
    {
        return User::factory()->create(['active' => true, 'role' => 'USER', 'crm_role' => 'admin']);
    }

    public function test_office_lead_is_marked_test_not_auto_assigned_and_can_be_filtered(): void
    {
        $consultant = User::factory()->create(['active' => true, 'role' => 'USER', 'crm_role' => 'consultant']);
        CrmSetting::put(['auto_assign' => 'round_robin', 'auto_assign_role' => 'consultant']);

        $this->postJson(self::CRM.'/api/v1/leads', $this->hollandLead(), ['X-Api-Token' => self::TOKEN])->assertCreated();
        $this->postJson(self::CRM.'/api/v1/leads', $this->hollandLead([
            'is_test' => false, 'contact' => ['email' => 'nha@example.com', 'phone' => '0901444555', 'full_name' => 'Khách ở nhà'],
        ]), ['X-Api-Token' => self::TOKEN])->assertCreated();

        $test = Lead::where('email', 'vanphong@example.com')->sole();
        $this->assertTrue($test->is_test);
        $this->assertNull($test->assigned_to, 'Khách test chưa tự chia cho tư vấn viên');
        $this->assertStringContainsString('Khách "Test"', $test->activities()->pluck('content')->implode("\n"));
        $home = Lead::where('email', 'nha@example.com')->sole();
        $this->assertFalse($home->is_test);
        $this->assertSame($consultant->id, $home->assigned_to, 'Khách thật vẫn tự chia như cũ');

        // Danh sách theo phạm vi của tài khoản: giao cả hai khách cho người xem để chỉ kiểm tra bộ lọc Test.
        $viewer = $this->admin();
        Lead::query()->update(['assigned_to' => $viewer->id]);
        $this->actingAs($viewer);
        // Chỉ xét dòng trong bảng (tên khách còn hiện ở khung thông báo trên đầu trang).
        $row = fn (string $name) => 'class="link-strong">'.$name.'</a>';
        $this->get(self::CRM.'/leads?test=only')->assertOk()->assertSee($row('Khách văn phòng'), false)->assertDontSee($row('Khách ở nhà'), false);
        $this->get(self::CRM.'/leads?test=hide')->assertOk()->assertSee($row('Khách ở nhà'), false)->assertDontSee($row('Khách văn phòng'), false);
        $this->get(self::CRM."/leads/{$test->id}")->assertOk()->assertSee('Khách test.')->assertSee('Giữ làm khách thật');

        // Giữ làm khách thật => khách chưa có người phụ trách được chia cho tư vấn viên như khách mới.
        $test->refresh()->update(['assigned_to' => null]);
        $this->patch(self::CRM."/leads/{$test->id}/keep-test");
        $this->assertSame($consultant->id, $test->fresh()->assigned_to);
    }

    public function test_admin_keeps_a_test_lead_as_real_or_deletes_it(): void
    {
        $this->postJson(self::CRM.'/api/v1/leads', $this->hollandLead(), ['X-Api-Token' => self::TOKEN])->assertCreated();
        $this->postJson(self::CRM.'/api/v1/leads', $this->hollandLead([
            'contact' => ['email' => 'thu@example.com', 'phone' => '0901666777', 'full_name' => 'Nhân viên làm thử'],
        ]), ['X-Api-Token' => self::TOKEN])->assertCreated();
        $keep = Lead::where('email', 'vanphong@example.com')->sole();
        $drop = Lead::where('email', 'thu@example.com')->sole();

        $this->actingAs($this->admin());
        $this->patch(self::CRM."/leads/{$keep->id}/keep-test")->assertRedirect();
        $this->assertFalse($keep->fresh()->is_test);
        $this->assertStringContainsString('giữ khách này làm khách thật', $keep->activities()->pluck('content')->implode("\n"));
        $this->patch(self::CRM."/leads/{$keep->id}/keep-test")->assertNotFound();

        $this->delete(self::CRM."/leads/{$drop->id}")->assertRedirect();
        $this->assertNull(Lead::find($drop->id));
    }

    public function test_real_customer_testing_again_at_the_office_stays_real(): void
    {
        $real = Lead::factory()->create(['email' => 'vanphong@example.com', 'is_test' => false]);

        $this->postJson(self::CRM.'/api/v1/leads', $this->hollandLead(), ['X-Api-Token' => self::TOKEN])->assertOk()->assertJsonPath('is_new', false);

        $this->assertFalse($real->fresh()->is_test);
        $this->assertStringContainsString('(làm bài tại văn phòng)', $real->activities()->pluck('content')->implode("\n"));
    }

    public function test_consultant_cannot_keep_or_delete_test_leads(): void
    {
        $this->postJson(self::CRM.'/api/v1/leads', $this->hollandLead(), ['X-Api-Token' => self::TOKEN])->assertCreated();
        $lead = Lead::where('email', 'vanphong@example.com')->sole();
        $consultant = User::factory()->create(['active' => true, 'role' => 'USER', 'crm_role' => 'consultant']);
        $lead->update(['assigned_to' => $consultant->id]);

        $this->actingAs($consultant)->patch(self::CRM."/leads/{$lead->id}/keep-test")->assertForbidden();
        $this->assertTrue($lead->fresh()->is_test);
    }
}
