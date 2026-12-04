<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lượt làm bài tại văn phòng (Thầy yêu cầu 04/12/2026): nhân viên mở bài cho khách đến trực tiếp, không giới hạn, không cần mã email.
 * Lượt này gửi sang CRM kèm dấu "test" để quản trị viên CRM xóa hoặc giữ làm khách thật. Chỉ thêm cột cho phép rỗng.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('test_sessions', function (Blueprint $table): void {
            $table->boolean('is_test')->nullable()->default(false)->after('source')->comment('Làm bài tại văn phòng bằng tài khoản nhân viên');
            $table->foreignId('office_user_id')->nullable()->after('is_test')->constrained('users')->nullOnDelete()->comment('Nhân viên mở bài');
        });
    }

    public function down(): void
    {
        Schema::table('test_sessions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('office_user_id');
            $table->dropColumn('is_test');
        });
    }
};
