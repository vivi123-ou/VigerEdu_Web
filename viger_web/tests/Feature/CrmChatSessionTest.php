<?php

namespace Tests\Feature;

use App\Models\ChatbotKnowledge;
use App\Models\ChatSession;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Phiên chat AI Chatbot (chat-session/2) và trang "Hội thoại chatbot" của CRM.
 */
class CrmChatSessionTest extends TestCase
{
    use RefreshDatabase;

    private const API = 'http://crm.viger.test/api/v1/chat-sessions';

    private const TOKEN = 'token-chatbot-test';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.crm_domain' => 'crm.viger.test',
            'crm.api_channels.1.token_hash' => hash('sha256', self::TOKEN),
        ]);
    }

    private function payload(array $messages, array $override = []): array
    {
        return array_replace_recursive([
            'schema_version' => 'chat-session/2',
            'event_id' => (string) Str::uuid(),
            'channel' => 'chatbot',
            'session_code' => 'CBabc123',
            'started_at' => '2026-12-04T09:00:00+07:00',
            'messages' => $messages,
        ], $override);
    }

    private function msg(int $seq, string $role, string $text): array
    {
        return ['seq' => $seq, 'role' => $role, 'text' => $text, 'at' => '2026-12-04T09:0'.$seq.':00+07:00'];
    }

    private function send(array $payload)
    {
        return $this->postJson(self::API, $payload, ['X-Api-Token' => self::TOKEN]);
    }

    public function test_messages_are_appended_without_duplicates(): void
    {
        $this->send($this->payload([$this->msg(1, 'user', 'Học phí ở Đức?'), $this->msg(2, 'assistant', 'Đại học công lập gần như miễn phí.')]))
            ->assertCreated()->assertJsonPath('received', 2);

        // Gửi lại tin 2 (mạng lỗi) kèm tin mới 3, 4
        $this->send($this->payload([$this->msg(2, 'assistant', 'Đại học công lập gần như miễn phí.'), $this->msg(3, 'user', 'Còn Berlin?'), $this->msg(4, 'assistant', 'Berlin có 30 trường.')]))
            ->assertOk()->assertJsonPath('received', 2)->assertJsonPath('message_count', 4);

        $session = ChatSession::sole();
        $this->assertSame(['Học phí ở Đức?', 'Đại học công lập gần như miễn phí.', 'Còn Berlin?', 'Berlin có 30 trường.'],
            $session->messages->pluck('text')->all());
        $this->assertNull($session->lead_id);
    }

    public function test_rejects_bad_token_wrong_channel_and_invalid_payload(): void
    {
        $this->postJson(self::API, $this->payload([$this->msg(1, 'user', 'Hi')]))->assertUnauthorized();
        $this->send($this->payload([$this->msg(1, 'user', 'Hi')], ['channel' => 'website']))->assertForbidden();
        $this->send($this->payload([['seq' => 1, 'role' => 'hacker', 'text' => 'x', 'at' => 'now']]))
            ->assertStatus(422)->assertJsonMissing(['hacker']);
        $this->assertSame(0, ChatSession::count());
    }

    public function test_links_existing_lead_by_phone(): void
    {
        $lead = Lead::create(['full_name' => 'Nguyễn Văn A', 'phone' => '0912345678', 'source' => 'website', 'status' => 'new']);

        $this->send($this->payload([$this->msg(1, 'user', 'SĐT của tôi 0912 345 678')], ['contact' => ['phone' => '+84912345678']]))
            ->assertCreated()->assertJsonPath('customer_code', $lead->code());

        $this->assertSame($lead->id, ChatSession::sole()->lead_id);
    }

    public function test_session_sent_before_lead_is_linked_when_lead_arrives(): void
    {
        $this->send($this->payload([$this->msg(1, 'user', 'Gọi tôi 0987654321')], ['contact' => ['phone' => '0987654321']]))->assertCreated();
        $this->assertNull(ChatSession::sole()->lead_id);

        $this->postJson('http://crm.viger.test/api/v1/leads', [
            'schema_version' => 'lead/2', 'event_id' => (string) Str::uuid(), 'channel' => 'chatbot',
            'consent' => ['agreed' => true, 'text' => 'Khách tự gửi SĐT trong khung chat.'],
            'contact' => ['phone' => '0987654321'],
        ], ['X-Api-Token' => self::TOKEN])->assertCreated();

        $this->assertSame(Lead::sole()->id, ChatSession::sole()->lead_id);
    }

    public function test_chat_pages_respect_permission_and_lead_scope(): void
    {
        $admin = User::factory()->create(['active' => true, 'role' => 'USER', 'crm_role' => 'admin']);
        $consultant = User::factory()->create(['active' => true, 'role' => 'USER', 'crm_role' => 'consultant']);
        $manager = User::factory()->create(['active' => true, 'role' => 'USER', 'crm_role' => 'manager']);
        $other = User::factory()->create(['active' => true, 'role' => 'USER', 'crm_role' => 'consultant']);

        $lead = Lead::create(['full_name' => 'Trần Thị B', 'phone' => '0911111111', 'source' => 'chatbot', 'status' => 'new', 'assigned_to' => $other->id]);
        $this->send($this->payload([$this->msg(1, 'user', 'Ausbildung điều dưỡng?')], ['session_code' => 'CBanon']))->assertCreated();
        $this->send($this->payload([$this->msg(1, 'user', 'Du học thạc sĩ')], ['session_code' => 'CBlead', 'contact' => ['phone' => '0911111111']]))->assertCreated();
        $anon = ChatSession::where('session_code', 'CBanon')->sole();
        $linked = ChatSession::where('session_code', 'CBlead')->sole();

        // Admin: thấy cả hai, mở được phiên
        $this->actingAs($admin)->get('http://crm.viger.test/chats')->assertOk()
            ->assertSee('Ausbildung điều dưỡng?')->assertSee('Du học thạc sĩ');
        $this->actingAs($admin)->get('http://crm.viger.test/chats/'.$linked->id)->assertOk()->assertSee('Trần Thị B');
        $this->actingAs($admin)->get('http://crm.viger.test/chats?q=Ausbildung')->assertOk()->assertDontSee('Du học thạc sĩ');

        // Consultant mặc định không có quyền chats.view
        $this->actingAs($consultant)->get('http://crm.viger.test/chats')->assertForbidden();

        // Manager (phạm vi nhóm, không quản lý $other): thấy phiên ẩn danh, không mở được phiên của khách ngoài phạm vi
        $this->actingAs($manager)->get('http://crm.viger.test/chats/'.$anon->id)->assertOk();
        $this->actingAs($manager)->get('http://crm.viger.test/chats/'.$linked->id)->assertForbidden();

        // Hồ sơ khách hiện khối "Hội thoại chatbot"
        $this->actingAs($admin)->get('http://crm.viger.test/leads/'.$lead->id)->assertOk()->assertSee('Hội thoại chatbot');
    }

    public function test_staff_can_teach_bot_from_a_bot_answer(): void
    {
        $admin = User::factory()->create(['active' => true, 'role' => 'USER', 'crm_role' => 'admin']);
        $consultant = User::factory()->create(['active' => true, 'role' => 'USER', 'crm_role' => 'consultant']);
        $this->send($this->payload([$this->msg(1, 'user', 'Học phí ở Đức bao nhiêu?'), $this->msg(2, 'assistant', 'Mình chưa hiểu câu hỏi.')]))->assertCreated();
        $session = ChatSession::firstOrFail();
        $botMsg = $session->messages()->where('seq', 2)->firstOrFail();
        $url = "http://crm.viger.test/chats/{$session->id}/messages/{$botMsg->id}/teach";

        // Form gợi ý sẵn câu khách hỏi
        $this->actingAs($admin)->get('http://crm.viger.test/chats/'.$session->id)->assertOk()
            ->assertSee('Dạy bot')->assertSee('hoc phi o duc bao nhieu');

        // Tạo mục mới
        $this->actingAs($admin)->post($url, [
            'title' => 'Học phí ở Đức', 'keywords' => 'Học phí, tiền học', 'answer' => 'Đại học công lập gần như miễn phí.', 'is_active' => '1',
        ])->assertRedirect()->assertSessionHas('success');
        $item = ChatbotKnowledge::firstOrFail();
        $this->assertSame(['hoc phi', 'tien hoc'], $item->keywords);
        $this->assertTrue($item->is_active);
        $this->assertSame($botMsg->id, $item->source_chat_message_id);
        $this->assertSame($admin->id, $item->updated_by);

        // Bổ sung từ khóa cho mục có sẵn, giữ câu trả lời cũ
        $this->actingAs($admin)->post($url, ['knowledge_id' => $item->id, 'keywords' => 'tuition, hoc phi', 'answer' => '', 'is_active' => '1'])
            ->assertRedirect();
        $item->refresh();
        $this->assertSame(['hoc phi', 'tien hoc', 'tuition'], $item->keywords);
        $this->assertSame('Đại học công lập gần như miễn phí.', $item->answer);
        $this->assertSame(1, ChatbotKnowledge::count());

        // Mục mới hiện trong API tri thức của chatbot; trang phiên chat đánh dấu đã dạy
        $this->actingAs($admin)->get('http://crm.viger.test/chats/'.$session->id)->assertSee('Đã dạy: Học phí ở Đức');

        // Thiếu dữ liệu => lỗi; không có quyền => 403
        $this->actingAs($admin)->post($url, ['keywords' => 'x'])->assertSessionHasErrors(['title', 'answer']);
        $this->actingAs($consultant)->post($url, ['title' => 'a', 'keywords' => 'b', 'answer' => 'c'])->assertForbidden();
    }

    public function test_agent_takeover_reply_and_feed_for_chatbot(): void
    {
        $admin = User::factory()->create(['active' => true, 'role' => 'USER', 'crm_role' => 'admin', 'full_name' => 'Nguyễn Thị Lan']);
        $manager = User::factory()->create(['active' => true, 'role' => 'USER', 'crm_role' => 'manager']);
        $consultant = User::factory()->create(['active' => true, 'role' => 'USER', 'crm_role' => 'consultant']);
        $this->send($this->payload([$this->msg(1, 'user', 'Cho mình gặp người thật'), $this->msg(2, 'assistant', 'Dạ.')]))->assertCreated();
        $session = ChatSession::firstOrFail();
        $crm = 'http://crm.viger.test/chats/'.$session->id;
        $feedApi = self::API.'/'.$session->session_code.'/agent';

        // Chưa tiếp quản: chatbot thấy mode bot
        $this->getJson($feedApi, ['X-Api-Token' => self::TOKEN])->assertOk()->assertJson(['mode' => 'bot', 'messages' => []]);
        $this->getJson(self::API.'/CBkhongco/agent', ['X-Api-Token' => self::TOKEN])->assertOk()->assertJsonPath('mode', 'bot');
        $this->getJson($feedApi)->assertUnauthorized();

        // Tiếp quản + nhắn
        $this->actingAs($admin)->post($crm.'/takeover')->assertRedirect();
        $this->actingAs($admin)->postJson($crm.'/reply', ['text' => 'Chào bạn, mình là Lan.'])
            ->assertCreated()->assertJsonPath('message.label', 'Nguyễn Thị Lan');

        $feed = $this->getJson($feedApi, ['X-Api-Token' => self::TOKEN])->assertOk()
            ->assertJsonPath('mode', 'agent')->assertJsonPath('agent', 'Lan')
            ->assertJsonPath('messages.0.text', 'Chào bạn, mình là Lan.');
        $lastId = $feed->json('messages.0.id');
        $this->getJson($feedApi.'?after_id='.$lastId, ['X-Api-Token' => self::TOKEN])->assertJsonPath('messages', []);

        // Chatbot gửi tiếp tin khách (seq 3) => không đụng tin tư vấn viên (seq null)
        $this->send($this->payload([$this->msg(3, 'user', 'Cảm ơn chị')]))->assertOk()->assertJsonPath('message_count', 4);

        // Trang CRM: feed + người khác không nhắn được khi đang có người trả lời
        $this->actingAs($admin)->getJson($crm.'/feed?after_id=0')->assertOk()->assertJsonPath('taken_over', true)->assertJsonCount(4, 'messages');
        $this->actingAs($admin)->get($crm)->assertOk()->assertSee('Trả lại cho bot')->assertSee('Nguyễn Thị Lan');
        $this->actingAs($manager)->postJson($crm.'/reply', ['text' => 'x'])->assertStatus(409);
        $this->actingAs($consultant)->post($crm.'/takeover')->assertForbidden();

        // Quá 15 phút không nhắn => tự về bot
        $this->travel(ChatSession::AGENT_IDLE_MINUTES + 1)->minutes();
        $this->getJson($feedApi, ['X-Api-Token' => self::TOKEN])->assertJsonPath('mode', 'bot');
        $this->assertNull($session->fresh()->agent_id);

        // Trả lại cho bot
        $this->actingAs($manager)->post($crm.'/takeover')->assertRedirect();
        $this->assertTrue($session->fresh()->isTakenOver());
        $this->actingAs($manager)->post($crm.'/release')->assertRedirect();
        $this->assertFalse($session->fresh()->isTakenOver());
    }

    public function test_customer_asking_for_human_enters_waiting_queue(): void
    {
        $admin = User::factory()->create(['active' => true, 'role' => 'USER', 'crm_role' => 'admin']);
        $manager = User::factory()->create(['active' => true, 'role' => 'USER', 'crm_role' => 'manager', 'full_name' => 'Trần Văn Quản']);
        $consultant = User::factory()->create(['active' => true, 'role' => 'USER', 'crm_role' => 'consultant']);

        $this->send($this->payload([$this->msg(1, 'user', 'Cho mình gặp tư vấn viên')], ['needs_agent' => true]))->assertCreated();
        $session = ChatSession::firstOrFail();
        $this->assertNotNull($session->needs_agent_at);

        // Báo trên mọi trang: admin + manager thấy, consultant (chưa có quyền trả lời) không
        $this->actingAs($admin)->getJson('http://crm.viger.test/chats/waiting')->assertOk()
            ->assertJsonPath('count', 1)->assertJsonPath('items.0.question', 'Cho mình gặp tư vấn viên');
        $this->actingAs($manager)->getJson('http://crm.viger.test/chats/waiting')->assertJsonPath('count', 1);
        $this->actingAs($consultant)->getJson('http://crm.viger.test/chats/waiting')->assertForbidden();
        $this->actingAs($admin)->get('http://crm.viger.test/chats')->assertOk()->assertSee('Khách đang chờ tư vấn viên');

        // Giao cho manager => admin (không được giao) không còn thấy trong ô báo
        $this->actingAs($admin)->post('http://crm.viger.test/chats/'.$session->id.'/assign', ['assigned_to' => $manager->id])
            ->assertSessionHas('success');
        $this->actingAs($admin)->getJson('http://crm.viger.test/chats/waiting')->assertJsonPath('count', 0);
        $this->actingAs($manager)->getJson('http://crm.viger.test/chats/waiting')->assertJsonPath('count', 1);
        $this->actingAs($admin)->post('http://crm.viger.test/chats/'.$session->id.'/assign', ['assigned_to' => $consultant->id])
            ->assertSessionHasErrors('assigned_to');

        // Tiếp quản => rời hàng chờ
        $this->actingAs($manager)->post('http://crm.viger.test/chats/'.$session->id.'/takeover');
        $this->assertNull($session->fresh()->needs_agent_at);
        $this->actingAs($manager)->getJson('http://crm.viger.test/chats/waiting')->assertJsonPath('count', 0);

        // Hết chờ (bot đã xin SĐT): chatbot gửi needs_agent=false => rời hàng chờ
        $session->fresh()->release();
        $this->send($this->payload([$this->msg(2, 'user', 'Alo')], ['needs_agent' => true]))->assertOk();
        $this->assertNotNull($session->fresh()->needs_agent_at);
        $this->send($this->payload([$this->msg(3, 'assistant', 'Bạn để lại SĐT nhé')], ['needs_agent' => false]))->assertOk();
        $this->assertNull($session->fresh()->needs_agent_at);
    }
}
