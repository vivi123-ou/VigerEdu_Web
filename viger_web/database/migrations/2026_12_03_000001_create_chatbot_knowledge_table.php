<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tri thức (câu hỏi thường gặp) của chatbot, quản trị trên Admin; viger_chatbot đọc qua API. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chatbot_knowledge', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->unique();          // mã ổn định, vd. hoc_phi (chatbot ghi log theo mã này)
            $table->string('title');                       // câu hỏi tiêu biểu, để quản trị viên dễ tìm
            $table->json('keywords');                      // từ khóa không dấu, chữ thường
            $table->text('answer');
            $table->json('suggestions')->nullable();       // nút gợi ý hiện kèm câu trả lời
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chatbot_knowledge');
    }
};
