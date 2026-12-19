<?php

namespace App\Filament\Resources\ChatbotKnowledge\Schemas;

use App\Models\ChatbotKnowledge;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ChatbotKnowledgeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Câu hỏi & từ khóa')
                    ->description('Chatbot chọn mục có nhiều từ khóa khớp nhất với câu khách hỏi. Từ khóa tự chuyển về không dấu, chữ thường khi lưu.')
                    ->schema([
                        TextInput::make('title')
                            ->label('Câu hỏi tiêu biểu')
                            ->placeholder('Ví dụ: Học phí ở Đức')
                            ->helperText('Chatbot cũng dùng câu này như một từ khóa: khách hỏi đúng câu này là khớp.')
                            ->required()
                            ->maxLength(255),
                        TagsInput::make('keywords')
                            ->label('Từ khóa')
                            ->placeholder('Gõ từ khóa rồi nhấn Enter')
                            ->helperText('Mỗi cách nói của khách là một cụm ngắn 2-4 chữ, nên có 5-10 cụm, ví dụ: "hoc phi", "tien hoc", "tuition". '
                                .'Cụm phải có chữ mang nghĩa (phí, bổng, visa...); đừng dùng một mình "du hoc", "duc", "truong", "bao nhieu". '
                                .'Xem hướng dẫn đầy đủ: viger_web/docs/HUONG_DAN_TRI_THUC_CHATBOT.md')
                            ->required(),
                    ]),

                Section::make('Câu trả lời')
                    ->schema([
                        Textarea::make('answer')
                            ->label('Nội dung trả lời')
                            ->helperText('Viết **chữ** để in đậm; link bắt đầu bằng https:// tự thành link; xuống dòng được giữ nguyên.')
                            ->rows(7)
                            ->required()
                            ->maxLength(3000),
                        TagsInput::make('suggestions')
                            ->label('Nút gợi ý hiện kèm câu trả lời')
                            ->placeholder('Gõ câu gợi ý rồi nhấn Enter')
                            ->helperText('Tối đa 4 nút. Nên dùng câu chatbot trả lời được, ví dụ: "Học phí ở Đức", "Trường ở Berlin", "Tư vấn trực tiếp".'),
                    ]),

                Section::make('Hiển thị')
                    ->schema([
                        Toggle::make('is_active')
                            ->label('Đang dùng')
                            ->helperText('Tắt để chatbot tạm không dùng mục này.')
                            ->default(true),
                        TextInput::make('sort_order')
                            ->label('Thứ tự')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->default(fn () => (int) ChatbotKnowledge::max('sort_order') + 1)
                            ->helperText('Khi hai mục khớp ngang nhau, mục đứng trước được chọn.'),
                        TextInput::make('code')
                            ->label('Mã')
                            ->helperText('Mã ổn định dùng trong log của chatbot. Để trống sẽ tự tạo từ câu hỏi tiêu biểu.')
                            ->alphaDash()
                            ->maxLength(64)
                            ->unique(ignoreRecord: true),
                    ])->columns(3),
            ]);
    }
}
