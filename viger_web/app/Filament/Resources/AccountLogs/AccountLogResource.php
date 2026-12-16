<?php

namespace App\Filament\Resources\AccountLogs;

use App\Filament\Resources\AccountLogs\Pages\ListAccountLogs;
use App\Models\AccountLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/** Nhật ký tài khoản quản trị: chỉ tài khoản chính xem được, chỉ đọc. */
class AccountLogResource extends Resource
{
    protected static ?string $model = AccountLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $navigationLabel = 'Nhật ký tài khoản';

    protected static ?string $modelLabel = 'nhật ký';

    protected static ?string $pluralModelLabel = 'Nhật ký tài khoản';

    protected static string|UnitEnum|null $navigationGroup = 'Cấu hình hệ thống';

    protected static ?string $slug = 'nhat-ky-tai-khoan';

    protected static ?int $navigationSort = 91;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isOwner();
    }

    public static function canViewAny(): bool
    {
        return static::canAccess();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Thời gian')->dateTime('d/m/Y H:i:s')->sortable(),
                TextColumn::make('action')->label('Thao tác')
                    ->formatStateUsing(fn (AccountLog $record) => $record->actionLabel())
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'login_failed', 'deleted', 'locked' => 'danger',
                        'password_changed', 'password_reset_self' => 'warning',
                        'login', 'logout' => 'gray',
                        default => 'primary',
                    }),
                TextColumn::make('actor_name')->label('Người thực hiện')->placeholder('Khách (chưa đăng nhập)')->searchable(),
                TextColumn::make('target_name')->label('Tài khoản')->placeholder('-')->searchable(),
                TextColumn::make('details_text')->label('Chi tiết')
                    ->state(fn (AccountLog $record) => self::describe($record))->placeholder('')
                    ->wrap(),
                TextColumn::make('ip')->label('IP')->placeholder('-')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('action')->label('Thao tác')->options(AccountLog::ACTIONS)->multiple(),
            ]);
    }

    private static function describe(AccountLog $record): string
    {
        $d = (array) $record->details;

        return match (true) {
            isset($d['fields']) => 'Đổi: '.implode(', ', $d['fields']),
            isset($d['username']) && $record->action === 'login_failed' => 'Tên đăng nhập đã gõ: '.$d['username'],
            default => '',
        };
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAccountLogs::route('/'),
        ];
    }
}
