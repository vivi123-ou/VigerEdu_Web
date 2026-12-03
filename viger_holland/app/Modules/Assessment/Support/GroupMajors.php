<?php

namespace App\Modules\Assessment\Support;

use App\Modules\Assessment\Models\Major;
use App\Modules\Assessment\Services\ScoringEngine;

/**
 * Làm gì:   Vài ngành học tại Đức tiêu biểu cho từng nhóm R, I, A, S, E, C: ngành đang dùng có mã Holland bắt đầu bằng chữ của nhóm,
 *           theo thứ tự sắp xếp ở danh mục Ngành học. Bật "Chỉ gợi ý ngành đã kiểm tra nguồn chính thức" thì chỉ lấy ngành đã kiểm tra.
 * Ai gọi:   Khối "6 nhóm Holland" ở trang mở đầu (resources/views/public/blocks/groups.blade.php).
 * Dữ liệu:  bảng majors (một truy vấn cho cả 6 nhóm).
 */
final class GroupMajors
{
    /**
     * @return array<string, list<array{name_vi: string, name_de: ?string}>>
     */
    public static function forLanding(int $perGroup): array
    {
        $onlyVerified = (bool) (TestConfig::current()['only_verified_majors'] ?? false);

        $majors = Major::query()
            ->where('is_active', true)
            ->when($onlyVerified, fn ($query) => $query->where('is_verified', true))
            ->orderBy('sort_order')->orderBy('id')
            ->get(['name_vi', 'name_de', 'holland_codes']);

        $result = [];

        foreach (str_split(ScoringEngine::ORDER) as $letter) {
            $result[$letter] = $majors
                ->filter(fn (Major $major) => collect($major->holland_codes ?? [])->contains(fn ($code) => str_starts_with((string) $code, $letter)))
                ->take(max(0, $perGroup))
                ->map(fn (Major $major) => ['name_vi' => (string) $major->name_vi, 'name_de' => $major->name_de])
                ->values()->all();
        }

        return $result;
    }
}
