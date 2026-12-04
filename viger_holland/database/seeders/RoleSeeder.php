<?php

namespace Database\Seeders;

use App\Modules\Access\Models\Permission;
use App\Modules\Access\Models\Role;
use App\Modules\Access\Permissions;
use Illuminate\Database\Seeder;

/**
 * Làm gì:   Nạp danh mục quyền và 3 vai trò có sẵn (Quản trị viên, Tư vấn viên, Nhân viên).
 * Ai gọi:   DatabaseSeeder. Chạy lại không trùng; vai trò đã có thì giữ nguyên quyền admin đã sửa.
 * Dữ liệu:  bảng permissions, roles, role_permission.
 */
class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $sort = 0;
        // Chữ của quyền do code định nghĩa (admin không sửa), nên chạy lại thì cập nhật theo bản mới nhất.
        $newCodes = [];
        foreach (Permissions::ALL as $code => [$name, $group, $description]) {
            $permission = Permission::updateOrCreate(['code' => $code], ['name' => $name, 'group' => $group, 'description' => $description, 'sort_order' => ++$sort]);
            if ($permission->wasRecentlyCreated) {
                $newCodes[] = $code;
            }
        }

        $sort = 0;
        foreach (Permissions::DEFAULT_ROLES as $code => [$name, $description, $permissions, $isSystem]) {
            $role = Role::firstOrCreate(['code' => $code], [
                'name' => $name, 'description' => $description, 'is_system' => $isSystem, 'is_active' => true, 'sort_order' => ++$sort,
            ]);

            if ($role->wasRecentlyCreated) {
                $ids = $permissions === ['*']
                    ? Permission::query()->pluck('id')
                    : Permission::query()->whereIn('code', $permissions)->pluck('id');
                $role->permissions()->sync($ids);
            } elseif ($newCodes !== []) {
                // Máy chủ đang chạy: quyền mới thêm sau (ví dụ "mở bài làm tại văn phòng") được gán cho vai trò có sẵn theo mặc định,
                // một lần lúc quyền vừa được tạo; quyền admin đã bỏ tick trước đó không bị gán lại.
                $grant = $permissions === ['*'] ? $newCodes : array_values(array_intersect($newCodes, $permissions));
                $role->permissions()->syncWithoutDetaching(Permission::query()->whereIn('code', $grant)->pluck('id'));
            }
        }
    }
}
