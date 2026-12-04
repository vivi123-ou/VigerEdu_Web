<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Khách xin gặp người thật trên chatbot => phiên vào hàng chờ (needs_agent_at), báo nhân viên trên mọi trang CRM.
 * assigned_to: người được giao phiên (mặc định người phụ trách khách; quản lý giao lại được).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_sessions', function (Blueprint $table) {
            $table->timestamp('needs_agent_at')->nullable()->after('agent_active_at')->index();
            $table->bigInteger('assigned_to')->nullable()->after('needs_agent_at'); // users.id là bigint có dấu
            $table->foreign('assigned_to')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('chat_sessions', function (Blueprint $table) {
            $table->dropForeign(['assigned_to']);
            $table->dropColumn(['needs_agent_at', 'assigned_to']);
        });
    }
};
