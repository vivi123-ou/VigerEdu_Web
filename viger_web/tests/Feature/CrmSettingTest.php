<?php

namespace Tests\Feature;

use App\Models\CrmSetting;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CrmSettingTest extends TestCase
{
    use RefreshDatabase;

    private const CRM = 'http://crm.viger.test';

    private const TOKEN = 'token-chatbot-test';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'app.crm_domain' => 'crm.viger.test',
            'crm.api_channels.1.token_hash' => hash('sha256', self::TOKEN),
        ]);
    }

    private function sendLead(string $phone): void
    {
        $this->postJson(self::CRM.'/api/v1/leads', [
            'schema_version' => 'lead/2',
            'event_id' => (string) Str::uuid(),
            'channel' => 'chatbot',
            'consent' => ['agreed' => true, 'text' => 'Đồng ý'],
            'contact' => ['phone' => $phone],
        ], ['X-Api-Token' => self::TOKEN])->assertCreated();
    }

    public function test_only_settings_permission_can_open(): void
    {
        $consultant = User::factory()->create(['active' => true, 'role' => 'USER', 'crm_role' => 'consultant']);
        $this->actingAs($consultant)->get(self::CRM.'/settings')->assertForbidden();

        $admin = User::factory()->create(['active' => true, 'role' => 'USER', 'crm_role' => 'admin']);
        $this->actingAs($admin)->get(self::CRM.'/settings')->assertOk()->assertSee('Cấu hình CRM')->assertSee('Kênh nhận khách')->assertDontSee('.env');
    }

    public function test_save_and_validate(): void
    {
        $admin = User::factory()->create(['active' => true, 'role' => 'USER', 'crm_role' => 'admin']);
        $base = ['idle_days' => 3, 'closed_days' => 14, 'auto_assign' => 'round_robin', 'auto_assign_role' => 'consultant'];

        $this->actingAs($admin)->put(self::CRM.'/settings', [...$base, 'idle_days' => 0, 'auto_assign_role' => 'super_admin'])
            ->assertSessionHasErrors(['idle_days', 'auto_assign_role']);

        $this->put(self::CRM.'/settings', $base)->assertRedirect(self::CRM.'/settings');
        $this->assertSame(3, CrmSetting::get('idle_days'));
        $this->assertSame(14, CrmSetting::get('closed_days'));

        $this->get(self::CRM.'/')->assertSee('3 ngày chưa có hoạt động');
        $this->get(self::CRM.'/pipeline')->assertSee('14 ngày gần nhất');
    }

    public function test_round_robin_assigns_new_api_leads_in_turn(): void
    {
        $a = User::factory()->create(['active' => true, 'role' => 'USER', 'crm_role' => 'consultant']);
        $b = User::factory()->create(['active' => true, 'role' => 'USER', 'crm_role' => 'consultant']);
        User::factory()->create(['active' => false, 'role' => 'USER', 'crm_role' => 'consultant']);

        // Mặc định tắt
        $this->sendLead('0911000001');
        $this->assertNull(Lead::firstWhere('phone', '0911000001')->assigned_to);

        CrmSetting::put(['auto_assign' => 'round_robin']);
        $this->sendLead('0911000002');
        $this->sendLead('0911000003');
        $this->sendLead('0911000004');

        $this->assertSame([$a->id, $b->id, $a->id], Lead::whereIn('phone', ['0911000002', '0911000003', '0911000004'])
            ->orderBy('phone')->pluck('assigned_to')->all());
        $this->assertStringContainsString('Tự động phân công', Lead::firstWhere('phone', '0911000002')->activities()->pluck('content')->implode("\n"));
    }

    public function test_chat_work_hours_are_edited_in_settings_and_served_to_chatbot(): void
    {
        $this->travelTo(now('Asia/Ho_Chi_Minh')->setDate(2026, 12, 4));
        $admin = User::factory()->create(['active' => true, 'role' => 'USER', 'crm_role' => 'admin']);
        $base = ['idle_days' => 7, 'closed_days' => 30, 'auto_assign' => 'off', 'auto_assign_role' => 'consultant'];
        $api = fn () => $this->getJson(self::CRM.'/api/v1/chat-settings', ['X-Api-Token' => self::TOKEN]);

        // Mặc định
        $api()->assertOk()->assertJsonPath('work_hours', 'T2-T6 08:00-17:30; T7 08:00-12:00')->assertJsonPath('holidays', []);
        $this->actingAs($admin)->get(self::CRM.'/settings')->assertOk()->assertSee('Giờ tư vấn viên trực chat');

        // T2 có nghỉ trưa, T3 một ca, các ngày khác tắt; ngày nghỉ gõ dạng d/m/Y, có ngày đã qua và ngày sai
        $work = ['T2' => ['on' => '1', 'ranges' => [['08:00', '12:00'], ['13:30', '17:30']]],
            'T3' => ['on' => '1', 'ranges' => [['09:00', '17:00'], ['', '']]],
            'T4' => ['on' => '0', 'ranges' => [['08:00', '17:30']]]];
        $this->actingAs($admin)->put(self::CRM.'/settings', [...$base, 'work' => $work,
            'chat_holidays' => "01/01/2027, 2026-01-01\n30/04/2027, sai-ngay, 01/01/2027"])->assertSessionHas('success');

        $this->assertSame('T2 08:00-12:00; T2 13:30-17:30; T3 09:00-17:00', CrmSetting::get('chat_work_hours'));
        $api()->assertJsonPath('work_hours', 'T2 08:00-12:00; T2 13:30-17:30; T3 09:00-17:00')
            ->assertJsonPath('holidays', ['2027-01-01', '2027-04-30']);  // bỏ ngày đã qua, ngày sai, ngày trùng

        // Giờ kết thúc trước giờ bắt đầu => báo lỗi, không lưu
        $this->actingAs($admin)->put(self::CRM.'/settings', [...$base, 'work' => ['T5' => ['on' => '1', 'ranges' => [['17:00', '08:00']]]]])
            ->assertSessionHasErrors('work');
        $this->assertSame('T2 08:00-12:00; T2 13:30-17:30; T3 09:00-17:00', CrmSetting::get('chat_work_hours'));

        // Lưu form không có phần giờ trực => giữ nguyên
        $this->actingAs($admin)->put(self::CRM.'/settings', $base);
        $this->assertSame('T2 08:00-12:00; T2 13:30-17:30; T3 09:00-17:00', CrmSetting::get('chat_work_hours'));

        $this->getJson(self::CRM.'/api/v1/chat-settings')->assertUnauthorized();
    }
}
