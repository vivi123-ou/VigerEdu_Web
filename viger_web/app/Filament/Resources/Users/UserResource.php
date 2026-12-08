<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rules\Password;
use UnitEnum;

/**
 * Tài khoản quản trị website: chỉ TÀI KHOẢN CHÍNH (users.is_owner) được vào.
 * Tài khoản chính cấp ID cho nhân sự cập nhật tin, đặt lại mật khẩu, khoá hoặc xoá họ.
 * Nhân sự tạo ở đây vào được /admin nhưng không có quyền gì trong CRM.
 */
class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $navigationLabel = 'Tài khoản quản trị';

    protected static ?string $modelLabel = 'tài khoản';

    protected static ?string $pluralModelLabel = 'Tài khoản quản trị';

    protected static string|UnitEnum|null $navigationGroup = 'Cấu hình hệ thống';

    protected static ?string $slug = 'tai-khoan';

    protected static ?int $navigationSort = 90;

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
        return static::canAccess();
    }

    public static function canEdit(Model $record): bool
    {
        return static::canAccess();
    }

    /** Không xoá tài khoản chính và không tự xoá chính mình. */
    public static function canDelete(Model $record): bool
    {
        return static::canAccess() && ! $record->is_owner && $record->id !== auth()->id();
    }

    /** Chỉ liệt kê người vào được trang quản trị web. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('role', 'ADMIN');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Thông tin tài khoản')->schema([
                TextInput::make('full_name')->label('Họ tên')->required()->maxLength(255),
                TextInput::make('username')->label('Tên đăng nhập (ID)')
                    ->required()->maxLength(100)->alphaDash()
                    ->unique(ignoreRecord: true),
                TextInput::make('email')->label('Email')->email()->maxLength(255)
                    ->unique(ignoreRecord: true)
                    ->required(fn (?User $record) => (bool) $record?->is_owner)
                    ->helperText(fn (?User $record) => $record?->is_owner ? 'Dùng để nhận mã khôi phục mật khẩu.' : null),
                TextInput::make('phone')->label('Số điện thoại')->tel()->maxLength(20)
                    ->helperText(fn (?User $record) => $record?->is_owner ? 'Dùng để nhận mã khôi phục mật khẩu qua SMS.' : null),
                Toggle::make('active')->label('Đang hoạt động')->default(true)
                    ->helperText('Tắt để khoá tài khoản (không đăng nhập được).')
                    ->disabled(fn (?User $record) => (bool) $record?->is_owner),
            ])->columns(2),

            Section::make('Mật khẩu')->schema([
                TextInput::make('password')->label(fn (string $operation) => $operation === 'create' ? 'Mật khẩu' : 'Mật khẩu mới')
                    ->password()->revealable()
                    ->rule(Password::min(8))
                    ->required(fn (string $operation) => $operation === 'create')
                    ->dehydrated(fn (?string $state) => filled($state))
                    ->helperText(fn (string $operation) => $operation === 'edit' ? 'Để trống nếu không đổi mật khẩu.' : 'Ít nhất 8 ký tự.'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('is_owner', 'desc')
            ->columns([
                TextColumn::make('full_name')->label('Họ tên')->searchable()
                    ->description(fn (User $record) => $record->is_owner ? 'Tài khoản chính' : 'Nhân sự cập nhật tin'),
                TextColumn::make('username')->label('Tên đăng nhập')->searchable(),
                TextColumn::make('email')->label('Email')->searchable()->placeholder('-'),
                TextColumn::make('phone')->label('Điện thoại')->placeholder('-'),
                IconColumn::make('active')->label('Hoạt động')->boolean(),
                TextColumn::make('created_at')->label('Ngày tạo')->date('d/m/Y')->sortable(),
            ])
            ->recordActions([
                Action::make('resetPassword')
                    ->label('Đặt lại mật khẩu')
                    ->icon(Heroicon::OutlinedKey)
                    ->color('warning')
                    ->modalHeading(fn (User $record) => 'Đặt lại mật khẩu cho '.$record->displayName())
                    ->schema([
                        TextInput::make('password')->label('Mật khẩu mới')->password()->revealable()
                            ->required()->rule(Password::min(8)),
                    ])
                    ->action(function (User $record, array $data) {
                        $record->update(['password' => $data['password']]);
                        Notification::make()->success()->title('Đã đặt lại mật khẩu. Hãy gửi mật khẩu mới cho '.$record->displayName().'.')->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
