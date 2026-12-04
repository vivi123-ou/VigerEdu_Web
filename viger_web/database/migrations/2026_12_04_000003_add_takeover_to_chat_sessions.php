<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tư vấn viên tiếp quản phiên chat (bot ngừng trả lời) và nhắn trực tiếp với khách.
 * Tin của tư vấn viên tạo trên CRM nên không có seq của kênh => seq cho phép null.
 * Thêm quyền "chats.reply" cho Admin, Manager.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_sessions', function (Blueprint $table) {
            $table->bigInteger('agent_id')->nullable()->after('lead_id');   // users.id là bigint có dấu
            $table->foreign('agent_id')->references('id')->on('users')->nullOnDelete();
            $table->timestamp('agent_active_at')->nullable()->after('agent_id'); // lần cuối tư vấn viên tiếp quản / nhắn
        });

        Schema::table('chat_messages', function (Blueprint $table) {
            $table->unsignedInteger('seq')->nullable()->change();
            $table->bigInteger('user_id')->nullable()->after('role');
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });

        if (Schema::hasTable('crm_permissions')) {
            DB::table('crm_permissions')->insertOrIgnore(['key' => 'chats.reply', 'label' => 'Tiếp quản và nhắn tin với khách', 'group' => 'Tư vấn']);
            $permId = DB::table('crm_permissions')->where('key', 'chats.reply')->value('id');
            foreach (DB::table('crm_roles')->whereIn('key', ['admin', 'manager'])->pluck('id') as $roleId) {
                DB::table('crm_role_permission')->insertOrIgnore(['role_id' => $roleId, 'permission_id' => $permId]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('chat_messages', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropColumn('user_id');
        });
        Schema::table('chat_sessions', function (Blueprint $table) {
            $table->dropForeign(['agent_id']);
            $table->dropColumn(['agent_id', 'agent_active_at']);
        });
        DB::table('crm_permissions')->where('key', 'chats.reply')->delete();
    }
};
