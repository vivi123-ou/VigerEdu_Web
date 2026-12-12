<?php

namespace App\Filament\Resources\ChatbotCatalogFiles\Pages;

use App\Filament\Resources\ChatbotCatalogFiles\ChatbotCatalogFileResource;
use App\Models\ChatbotCatalogFile;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListChatbotCatalogFiles extends ListRecords
{
    protected static string $resource = ChatbotCatalogFileResource::class;

    /** Bản gốc 16 bang / 390 trường (giống file đi kèm viger_chatbot), dùng làm mẫu khi chưa tải file nào. */
    public const TEMPLATE = 'chatbot/mau_du_lieu_bang_truong.xlsx';

    protected ?string $subheading = 'Chatbot dùng file "Đang dùng". Chưa tải file nào thì chatbot dùng file Excel đi kèm chatbot.';

    protected function getHeaderActions(): array
    {
        return [
            // Sửa trên bản mới nhất: có file đang dùng thì tải file đó, chưa có thì tải bản gốc
            Action::make('template')
                ->label('Tải file mẫu')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->action(function () {
                    $current = ChatbotCatalogFile::current();
                    if ($current && is_file($current->absolutePath())) {
                        return response()->download($current->absolutePath(), 'du_lieu_bang_truong_dang_dung.xlsx');
                    }

                    return response()->download(resource_path(self::TEMPLATE), 'mau_du_lieu_bang_truong.xlsx');
                }),
            CreateAction::make()->label('Tải file mới'),
        ];
    }
}
