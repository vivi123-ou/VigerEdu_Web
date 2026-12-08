<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tài khoản chính (chủ website) + số điện thoại để khôi phục mật khẩu.
 * Đánh dấu sẵn tài khoản có email ADMIN_OWNER_EMAIL (mặc định info@spn.com.vn) là tài khoản chính.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->after('email');
            $table->boolean('is_owner')->default(false)->after('role');
        });

        DB::table('users')
            ->where('email', config('admin.owner_email'))
            ->update(['is_owner' => true, 'phone' => config('admin.owner_phone')]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'is_owner']);
        });
    }
};
