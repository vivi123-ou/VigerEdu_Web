<?php

namespace App\Filament\Resources\ChatbotKnowledge\Pages;

use App\Filament\Resources\ChatbotKnowledge\ChatbotKnowledgeResource;
use App\Support\ChatbotChips;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\TagsInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListChatbotKnowledge extends ListRecords
{
    protected static string $resource = ChatbotKnowledgeResource::class;

    public function getSubheading(): ?string
    {
        $chips = ChatbotChips::for('vi');

        return 'Nút gợi ý khi mở khung chat: '.($chips ? implode(' · ', $chips) : 'chưa có')
            .'. Nút "Tư vấn trực tiếp" luôn hiện cố định.';
    }

    protected function getHeaderActions(): array
    {
        return [
            // 3 nút hiện ngay khi khách mở khung chat (trước khi hỏi gì)
            Action::make('chips')
                ->label('Nút gợi ý mở đầu')
                ->icon(Heroicon::OutlinedSparkles)
                ->color('gray')
                ->modalHeading('Nút gợi ý khi mở khung chat')
                ->modalDescription('Tối đa '.ChatbotChips::MAX.' nút. Khách bấm nút = gửi đúng câu đó cho chatbot, nên dùng câu chatbot trả lời được '
                    .'(có từ khóa trong Tri thức, hoặc tên bang / thành phố). Để trống = không hiện nút gợi ý nào. '
                    .'Nút "Tư vấn trực tiếp" luôn hiện riêng, không cần thêm ở đây.')
                ->fillForm(fn () => ['vi' => ChatbotChips::saved('vi'), 'en' => ChatbotChips::saved('en')])
                ->schema([
                    TagsInput::make('vi')
                        ->label('Trang tiếng Việt')
                        ->placeholder('Gõ câu gợi ý rồi nhấn Enter')
                        ->helperText('Ví dụ: Học phí ở Đức, Trường ở Berlin, Hồ sơ visa du học')
                        ->nestedRecursiveRules(['string', 'max:60'])
                        ->rules(['array', 'max:'.ChatbotChips::MAX]),
                    TagsInput::make('en')
                        ->label('Trang tiếng Anh')
                        ->placeholder('Type a suggestion and press Enter')
                        ->helperText('Trang tiếng Anh dùng câu trả lời soạn sẵn. Ví dụ: Tuition fees in Germany')
                        ->nestedRecursiveRules(['string', 'max:60'])
                        ->rules(['array', 'max:'.ChatbotChips::MAX]),
                ])
                ->action(function (array $data) {
                    ChatbotChips::save('vi', $data['vi'] ?? []);
                    ChatbotChips::save('en', $data['en'] ?? []);
                    Notification::make()->title('Đã lưu nút gợi ý. Tải lại trang web để thấy.')->success()->send();
                }),
            CreateAction::make(),
        ];
    }
}
