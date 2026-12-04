<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Làm gì:   Đổi múi giờ ứng dụng từ UTC sang Asia/Ho_Chi_Minh (config/app.php). Thời gian đã lưu trong các bảng CRM
 *           được ghi theo giờ UTC => cộng 7 tiếng để hiển thị đúng giờ Việt Nam. Chạy một lần khi deploy (migrate).
 *           Giờ hẹn (appointments.scheduled_at) do người dùng gõ theo giờ Việt Nam => vốn đã đúng, KHÔNG cộng.
 * Ai gọi:   php artisan migrate.
 * Dữ liệu:  các cột datetime / timestamp của bảng CRM (cột ngày như ngày sinh không đổi).
 *           Bảng của web chính (bài viết, trang, liên hệ…) KHÔNG đổi ở đây.
 */
return new class extends Migration
{
    private const TABLES = [
        'leads', 'lead_activities', 'appointments', 'crm_intake_events', 'crm_audit_logs',
        'crm_settings', 'crm_roles', 'crm_permissions', 'crm_teams',
    ];

    /** Cột người dùng nhập theo giờ Việt Nam — giữ nguyên */
    private const KEEP = ['appointments.scheduled_at'];

    public function up(): void
    {
        $this->shift(7);
    }

    public function down(): void
    {
        $this->shift(-7);
    }

    private function shift(int $hours): void
    {
        $driver = DB::connection()->getDriverName();

        foreach (self::TABLES as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $columns = collect(Schema::getColumns($table))
                ->filter(fn (array $c) => in_array(strtolower($c['type_name']), ['datetime', 'timestamp'], true))
                ->pluck('name')
                ->reject(fn (string $col) => in_array("{$table}.{$col}", self::KEEP, true));

            foreach ($columns as $col) {
                $expr = $driver === 'sqlite'
                    ? "datetime(\"{$col}\", '".sprintf('%+d', $hours)." hours')"
                    : "DATE_ADD(`{$col}`, INTERVAL {$hours} HOUR)";

                DB::table($table)->whereNotNull($col)->update([$col => DB::raw($expr)]);
            }
        }
    }
};
