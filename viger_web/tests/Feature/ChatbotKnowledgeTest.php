<?php

namespace Tests\Feature;

use App\Filament\Resources\ChatbotKnowledge\Pages\CreateChatbotKnowledge;
use App\Filament\Resources\ChatbotKnowledge\Pages\ListChatbotKnowledge;
use App\Models\ChatbotKnowledge;
use App\Models\User;
use App\Support\ChatbotChips;
use Database\Seeders\ChatbotKnowledgeSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ChatbotKnowledgeTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'test-chatbot-token';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.chatbot.knowledge_token_hash' => hash('sha256', self::TOKEN)]);
    }

    private function actingAsAdmin(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'ADMIN', 'active' => true]));
        Filament::setCurrentPanel('admin');
    }

    public function test_seeder_imports_current_faq_and_does_not_overwrite_edits(): void
    {
        $this->seed(ChatbotKnowledgeSeeder::class);
        $this->assertSame(12, ChatbotKnowledge::count());

        ChatbotKnowledge::where('code', 'hoc_phi')->update(['answer' => 'Đã sửa trên Admin']);
        $this->seed(ChatbotKnowledgeSeeder::class);

        $this->assertSame(12, ChatbotKnowledge::count());
        $this->assertSame('Đã sửa trên Admin', ChatbotKnowledge::where('code', 'hoc_phi')->value('answer'));
    }

    public function test_admin_can_list_and_create_knowledge_with_normalized_keywords(): void
    {
        $this->seed(ChatbotKnowledgeSeeder::class);
        $this->actingAsAdmin();

        Livewire::test(ListChatbotKnowledge::class)->assertOk()->assertSee('Học phí ở Đức');

        Livewire::test(CreateChatbotKnowledge::class)
            ->fillForm([
                'title' => 'Học bổng DAAD',
                'keywords' => ['Học bổng', 'DAAD', 'học bổng'],
                'answer' => 'DAAD có nhiều chương trình học bổng cho sinh viên quốc tế.',
                'suggestions' => ['Học phí ở Đức', ' '],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $item = ChatbotKnowledge::where('title', 'Học bổng DAAD')->firstOrFail();
        $this->assertSame(['hoc bong', 'daad'], $item->keywords);
        $this->assertSame(['Học phí ở Đức'], $item->suggestions);
        $this->assertSame('hoc_bong_daad', $item->code);
        $this->assertTrue($item->is_active);
    }

    public function test_api_requires_valid_token(): void
    {
        $this->getJson('/api/v1/chatbot/knowledge')->assertUnauthorized();
        $this->withToken('wrong')->getJson('/api/v1/chatbot/knowledge')->assertUnauthorized();

        config(['services.chatbot.knowledge_token_hash' => null]);
        $this->withToken(self::TOKEN)->getJson('/api/v1/chatbot/knowledge')->assertUnauthorized();
    }

    public function test_api_returns_only_active_items_in_chatbot_format(): void
    {
        ChatbotKnowledge::create(['code' => 'b', 'title' => 'B', 'keywords' => ['hoc phi'], 'answer' => 'Trả lời B', 'sort_order' => 2]);
        ChatbotKnowledge::create(['code' => 'a', 'title' => 'A', 'keywords' => ['Visa'], 'answer' => 'Trả lời A', 'suggestions' => ['Tư vấn trực tiếp'], 'sort_order' => 1]);
        ChatbotKnowledge::create(['code' => 'off', 'title' => 'Tắt', 'keywords' => ['x'], 'answer' => 'Không dùng', 'is_active' => false]);

        $this->withToken(self::TOKEN)->getJson('/api/v1/chatbot/knowledge')
            ->assertOk()
            ->assertJsonStructure(['version', 'items'])
            ->assertJsonCount(2, 'items')
            ->assertJsonPath('items.0', ['id' => 'a', 'title' => 'A', 'keywords' => ['visa'], 'answer' => 'Trả lời A', 'suggestions' => ['Tư vấn trực tiếp']])
            ->assertJsonPath('items.1.id', 'b');
    }

    public function test_admin_edits_opening_chips_shown_in_chat_widget(): void
    {
        // Mặc định: không có nút gợi ý, chỉ có nút cố định "Tư vấn trực tiếp"
        $this->get('/lien-he')->assertOk()->assertSee('id="chatbot-live"', false)->assertSee('Tư vấn trực tiếp')
            ->assertDontSee('class="chatbot-chip">', false);

        $this->actingAsAdmin();
        Livewire::test(ListChatbotKnowledge::class)
            ->callAction('chips', ['vi' => ['Học bổng DAAD', ' ', 'Du học nghề'], 'en' => []])
            ->assertHasNoActionErrors();

        $this->assertSame(['Học bổng DAAD', 'Du học nghề'], ChatbotChips::saved('vi'));  // bỏ ô rỗng
        $this->get('/lien-he')->assertSee('Học bổng DAAD')->assertSee('Du học nghề')->assertSee('Tư vấn trực tiếp');
        Livewire::test(ListChatbotKnowledge::class)->assertSee('Học bổng DAAD · Du học nghề');

        // Quá 3 nút => báo lỗi, không lưu
        Livewire::test(ListChatbotKnowledge::class)
            ->callAction('chips', ['vi' => ['a', 'b', 'c', 'd']])
            ->assertHasActionErrors(['vi']);
        $this->assertSame(['Học bổng DAAD', 'Du học nghề'], ChatbotChips::saved('vi'));

        // Để trống => không còn nút gợi ý, nút "Tư vấn trực tiếp" vẫn còn
        Livewire::test(ListChatbotKnowledge::class)->callAction('chips', ['vi' => [], 'en' => []]);
        $this->get('/lien-he')->assertDontSee('Học bổng DAAD')->assertSee('Tư vấn trực tiếp');
    }
}
