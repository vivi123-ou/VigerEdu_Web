<?php

namespace App\Filament\Pages\Auth;

use App\Http\Middleware\RequireTwoFactorSession;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

/**
 * Đăng nhập Filament bằng tên đăng nhập (username) thay cho email,
 * giống trang /login tự tạo (App\Http\Controllers\Auth\LoginController).
 */
class Login extends BaseLogin
{
    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('username')
            ->label('Tên đăng nhập')
            ->required()
            ->autocomplete('username')
            ->autofocus();
    }

    protected function getCredentialsFromFormData(#[SensitiveParameter] array $data): array
    {
        return [
            'username' => $data['username'],
            'password' => $data['password'],
            'active' => true,
        ];
    }

    /** Đánh dấu phiên đã qua đăng nhập Filament (kể cả bước nhập mã 2FA nếu tài khoản đã bật). */
    public function authenticate(): ?LoginResponse
    {
        $response = parent::authenticate();

        if (Filament::auth()->check()) {
            session()->put(RequireTwoFactorSession::SESSION_KEY, Filament::auth()->id());
        }

        return $response;
    }

    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages([
            'data.username' => 'Tên đăng nhập hoặc mật khẩu không đúng.',
        ]);
    }
}
