<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * "Dạy bot từ hội thoại": nhân viên CRM tạo / sửa mục tri thức ngay từ một tin nhắn trong phiên chat.
 * Lưu nguồn (tin nhắn nào, ai dạy) và thêm quyền "chats.teach" cho Admin, Manager.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chatbot_knowledge', function (Blueprint $table) {
            $table->foreignId('source_chat_message_id')->nullable()->after('sort_order')->constrained('chat_messages')->nullOnDelete();
            $table->bigInteger('updated_by')->nullable()->after('source_chat_message_id');
            $table->foreign('updated_by')->references('id')->on('users')->nullOnDelete();
        });

        if (Schema::hasTable('crm_permissions')) {
            DB::table('crm_permissions')->insertOrIgnore(['key' => 'chats.teach', 'label' => 'Dạy chatbot từ hội thoại', 'group' => 'Tư vấn']);
            $permId = DB::table('crm_permissions')->where('key', 'chats.teach')->value('id');
            foreach (DB::table('crm_roles')->whereIn('key', ['admin', 'manager'])->pluck('id') as $roleId) {
                DB::table('crm_role_permission')->insertOrIgnore(['role_id' => $roleId, 'permission_id' => $permId]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('chatbot_knowledge', function (Blueprint $table) {
            $table->dropForeign(['source_chat_message_id']);
            $table->dropForeign(['updated_by']);
            $table->dropColumn(['source_chat_message_id', 'updated_by']);
        });
        DB::table('crm_permissions')->where('key', 'chats.teach')->delete();
    }
};
