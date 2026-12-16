<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\EditProfile as BaseEditProfile;
use Filament\Schemas\Schema;

/**
 * Trang "Hồ sơ" của người đang đăng nhập: chỉ đổi mật khẩu (cần mật khẩu hiện tại)
 * và quản lý xác thực hai lớp. Họ tên / tên đăng nhập / email do tài khoản chính sửa ở Tài khoản quản trị.
 */
class EditProfile extends BaseEditProfile
{
    public function form(Schema $schema): Schema
    {
        return $schema->components([
            $this->getPasswordFormComponent(),
            $this->getPasswordConfirmationFormComponent(),
            $this->getCurrentPasswordFormComponent(),
        ]);
    }
}
