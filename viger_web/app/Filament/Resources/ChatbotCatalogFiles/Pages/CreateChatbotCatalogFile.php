<?php

namespace App\Filament\Resources\ChatbotCatalogFiles\Pages;

use App\Filament\Resources\ChatbotCatalogFiles\ChatbotCatalogFileResource;
use App\Models\ChatbotCatalogFile;
use App\Support\ChatbotCatalogInspector;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class CreateChatbotCatalogFile extends CreateRecord
{
    protected static string $resource = ChatbotCatalogFileResource::class;

    protected static ?string $title = 'Tải file dữ liệu bang & trường';

    protected static bool $canCreateAnother = false;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $disk = Storage::disk(ChatbotCatalogFile::DISK);
        $absolute = $disk->path($data['path']);

        try {
            $counts = ChatbotCatalogInspector::inspect($absolute);
        } catch (RuntimeException $e) {
            $disk->delete($data['path']);
            Notification::make()->danger()->title('File không hợp lệ, chưa lưu')->body($e->getMessage())->persistent()->send();
            $this->halt();
        }

        return $data + [
            'size' => $disk->size($data['path']),
            'sha256' => hash_file('sha256', $absolute),
            'region_count' => $counts['regions'],
            'school_count' => $counts['schools'],
            'uploaded_by' => auth()->id(),
            'original_name' => $data['original_name'] ?? basename($data['path']),
        ];
    }

    protected function afterCreate(): void
    {
        /** @var ChatbotCatalogFile $file */
        $file = $this->record;
        $file->activate();
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return "Đã lưu: {$this->record->region_count} bang, {$this->record->school_count} trường. Chatbot nhận dữ liệu mới trong khoảng 1 phút.";
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
