<?php

namespace App\Filament\Resources\ChatbotCatalogFiles\Pages;

use App\Filament\Resources\ChatbotCatalogFiles\ChatbotCatalogFileResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListChatbotCatalogFiles extends ListRecords
{
    protected static string $resource = ChatbotCatalogFileResource::class;

    protected ?string $subheading = 'Chatbot dùng file "Đang dùng". Chưa tải file nào thì chatbot dùng file Excel đi kèm chatbot.';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tải file mới'),
        ];
    }
}
