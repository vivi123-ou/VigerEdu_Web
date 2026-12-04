<?php

namespace App\Filament\Resources\ChatbotKnowledge;

use App\Filament\Resources\ChatbotKnowledge\Pages\CreateChatbotKnowledge;
use App\Filament\Resources\ChatbotKnowledge\Pages\EditChatbotKnowledge;
use App\Filament\Resources\ChatbotKnowledge\Pages\ListChatbotKnowledge;
use App\Filament\Resources\ChatbotKnowledge\Schemas\ChatbotKnowledgeForm;
use App\Filament\Resources\ChatbotKnowledge\Tables\ChatbotKnowledgeTable;
use App\Models\ChatbotKnowledge;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/** Admin > Tri thức Chatbot: các câu hỏi thường gặp mà chatbot trả lời (viger_chatbot đọc qua API). */
class ChatbotKnowledgeResource extends Resource
{
    protected static ?string $model = ChatbotKnowledge::class;

    protected static ?string $slug = 'tri-thuc-chatbot';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?string $navigationLabel = 'Tri thức Chatbot';

    protected static ?string $modelLabel = 'mục tri thức';

    protected static ?string $pluralModelLabel = 'Tri thức Chatbot';

    protected static string|UnitEnum|null $navigationGroup = 'Chatbot AI';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return ChatbotKnowledgeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ChatbotKnowledgeTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListChatbotKnowledge::route('/'),
            'create' => CreateChatbotKnowledge::route('/create'),
            'edit' => EditChatbotKnowledge::route('/{record}/edit'),
        ];
    }
}
