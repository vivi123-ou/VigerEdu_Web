<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Các lần tải file Excel dữ liệu bang + trường cho chatbot; bản is_active là bản chatbot đang dùng.
        Schema::create('chatbot_catalog_files', function (Blueprint $table) {
            $table->id();
            $table->string('original_name');
            $table->string('path');
            $table->unsignedInteger('size');
            $table->char('sha256', 64);
            $table->unsignedInteger('region_count');
            $table->unsignedInteger('school_count');
            $table->string('note')->nullable();
            $table->boolean('is_active')->default(false)->index();
            // users.id trên MySQL hiện là bigint có dấu => không dùng foreignId (unsigned) để khóa ngoại khớp kiểu
            $table->bigInteger('uploaded_by')->nullable();
            $table->foreign('uploaded_by')->references('id')->on('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chatbot_catalog_files');
    }
};
