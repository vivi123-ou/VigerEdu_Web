<?php

namespace App\Filament\Resources\ChatbotCatalogFiles;

use App\Filament\Resources\ChatbotCatalogFiles\Pages\CreateChatbotCatalogFile;
use App\Filament\Resources\ChatbotCatalogFiles\Pages\ListChatbotCatalogFiles;
use App\Models\ChatbotCatalogFile;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Number;
use UnitEnum;

/** Admin > Chatbot AI > Dữ liệu bang & trường: tải file Excel mới, chatbot tự nạp trong khoảng 1 phút. */
class ChatbotCatalogFileResource extends Resource
{
    protected static ?string $model = ChatbotCatalogFile::class;

    protected static ?string $slug = 'du-lieu-bang-truong';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected static ?string $navigationLabel = 'Dữ liệu bang & trường';

    protected static ?string $modelLabel = 'file dữ liệu';

    protected static ?string $pluralModelLabel = 'Dữ liệu bang & trường';

    protected static string|UnitEnum|null $navigationGroup = 'Chatbot AI';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Text::make('Tải file Excel cùng mẫu với file hiện tại: 2 sheet DM_KHU_VUC (bang) và DM_TRUONG (trường), giữ nguyên tên cột. '
                .'Hệ thống kiểm tra file trước khi lưu; file hợp lệ sẽ được dùng ngay, chatbot nhận dữ liệu mới trong khoảng 1 phút.'),
            FileUpload::make('path')
                ->label('File Excel (.xlsx)')
                ->disk(ChatbotCatalogFile::DISK)
                ->directory(ChatbotCatalogFile::DIRECTORY)
                ->visibility('private')
                ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])
                ->maxSize(20 * 1024)
                ->storeFileNamesIn('original_name')
                ->required(),
            TextInput::make('note')->label('Ghi chú (đã sửa gì)')->maxLength(255),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                IconColumn::make('is_active')->label('Đang dùng')->boolean(),
                TextColumn::make('original_name')->label('Tên file')->description(fn (ChatbotCatalogFile $r) => $r->note)->wrap(),
                TextColumn::make('region_count')->label('Số bang'),
                TextColumn::make('school_count')->label('Số trường'),
                TextColumn::make('size')->label('Dung lượng')->formatStateUsing(fn ($state) => Number::fileSize($state)),
                TextColumn::make('uploader.name')->label('Người tải')->placeholder('—'),
                TextColumn::make('created_at')->label('Thời gian')->dateTime('d/m/Y H:i'),
            ])
            ->recordActions([
                Action::make('activate')
                    ->label('Dùng bản này')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->hidden(fn (ChatbotCatalogFile $r) => $r->is_active)
                    ->requiresConfirmation()
                    ->modalDescription('Chatbot sẽ chuyển sang dữ liệu của file này trong khoảng 1 phút.')
                    ->action(function (ChatbotCatalogFile $r) {
                        $r->activate();
                        Notification::make()->success()->title('Đã chuyển chatbot sang file này')->send();
                    }),
                Action::make('download')
                    ->label('Tải về')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->action(fn (ChatbotCatalogFile $r) => response()->download($r->absolutePath(), $r->original_name)),
                DeleteAction::make()->hidden(fn (ChatbotCatalogFile $r) => $r->is_active),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListChatbotCatalogFiles::route('/'),
            'create' => CreateChatbotCatalogFile::route('/create'),
        ];
    }
}
