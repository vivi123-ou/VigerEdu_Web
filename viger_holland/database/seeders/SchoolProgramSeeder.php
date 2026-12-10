<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Modules\Schools\Services\ProgramImport;
use Illuminate\Database\Seeder;

/**
 * Làm gì:   Nạp các file trường ↔ ngành đã được Thầy duyệt (database/seeders/data/schools/programs/*.csv) vào "Trường đại học" > "Ngành của trường".
 *           Mỗi file chỉ nạp MỘT lần (ghi tên file vào settings.school_programs_seeded), nên sau đó admin sửa, xóa,
 *           thay ngành bằng tay thì chạy lại seeder cũng không bị nạp đè. Đợt mới: thêm file mới vào thư mục rồi chạy seeder.
 * Ai gọi:   DatabaseSeeder; trên máy chủ: php artisan db:seed --class=SchoolProgramSeeder
 * Dữ liệu:  school_programs (qua ProgramImport, cùng cách với nút "Nhập từ Excel"); cần trường (SchoolSeeder) và ngành (CatalogSeeder) có trước.
 */
class SchoolProgramSeeder extends Seeder
{
    public const SETTING_KEY = 'school_programs_seeded';

    public function run(): void
    {
        $done = json_decode((string) Setting::query()->where('key', self::SETTING_KEY)->value('value'), true) ?: [];
        $files = glob(database_path('seeders/data/schools/programs/*.csv')) ?: [];
        sort($files);

        foreach ($files as $path) {
            $name = basename($path);
            if (in_array($name, $done, true)) {
                continue;
            }

            $import = new ProgramImport;
            $stats = $import->import($path, $import->guess($import->headers($path)));
            $this->command?->info(sprintf('%s: thêm %d, cập nhật %d, bỏ qua %d', $name, $stats['created'], $stats['updated'], $stats['skipped']));
            foreach ($stats['problems'] as $problem) {
                $this->command?->warn('  '.$problem);
            }

            $done[] = $name;
        }

        Setting::put(self::SETTING_KEY, (string) json_encode($done, JSON_UNESCAPED_UNICODE), 'schools');
        Setting::flushCache();
    }
}
