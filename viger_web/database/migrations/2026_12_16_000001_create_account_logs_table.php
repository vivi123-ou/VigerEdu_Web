<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Nhật ký thao tác trên tài khoản quản trị (tạo, sửa, khoá, đặt lại mật khẩu, xoá, đăng nhập). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('actor_id')->nullable()->index();
            $table->string('actor_name')->nullable();
            $table->unsignedBigInteger('target_id')->nullable()->index();
            $table->string('target_name')->nullable();
            $table->string('action', 40)->index();
            $table->json('details')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_logs');
    }
};
