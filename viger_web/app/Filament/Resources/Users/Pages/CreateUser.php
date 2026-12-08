<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    /** Nhân sự cập nhật tin: vào được /admin, không có quyền CRM, không phải tài khoản chính. */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return [
            ...$data,
            'role' => 'ADMIN',
            'crm_role' => User::WEB_EDITOR_CRM_ROLE,
            'is_owner' => false,
        ];
    }
}
