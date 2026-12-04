<?php

namespace App\Filament\Resources\ChatbotKnowledge\Tables;

use App\Models\ChatbotKnowledge;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class ChatbotKnowledgeTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('sort_order')->label('STT')->sortable()->width('70px'),
                TextColumn::make('title')
                    ->label('Câu hỏi tiêu biểu')
                    ->searchable(['title', 'answer', 'keywords'])
                    ->description(fn (ChatbotKnowledge $record) => Str::limit($record->answer, 90))
                    ->wrap(),
                TextColumn::make('keywords')
                    ->label('Từ khóa')
                    ->badge()
                    ->limitList(4)
                    ->expandableLimitedList(),
                ToggleColumn::make('is_active')->label('Đang dùng'),
                TextColumn::make('updated_at')->label('Cập nhật')->since()->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label('Đang dùng'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
