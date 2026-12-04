<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Khách "Test" (hợp đồng kết nối 3.3, Thầy yêu cầu 04/12/2026): khách làm bài Holland tại văn phòng bằng tài khoản nhân viên.
 * Quản trị viên CRM chọn "Giữ làm khách thật" (bỏ nhãn) hoặc xóa. Chỉ thêm cột cho phép rỗng.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table): void {
            $table->boolean('is_test')->nullable()->default(false)->after('source');
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table): void {
            $table->dropColumn('is_test');
        });
    }
};
