<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phiên chat từ các kênh (chatbot website) — HOP_DONG_KET_NOI mục 2.3, gói chat-session/2.
 * Thêm quyền "chats.view" cho Admin, Manager (Super Admin luôn có mọi quyền).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('channel', 40);
            $table->string('session_code', 64);
            $table->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->string('contact_phone', 20)->nullable()->index();   // dạng 0…, để gắn khách khi CRM có hồ sơ sau
            $table->string('contact_email')->nullable();
            $table->string('page_url', 500)->nullable();
            $table->unsignedInteger('message_count')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('last_message_at')->nullable()->index();
            $table->timestamps();
            $table->unique(['channel', 'session_code']);
        });

        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chat_session_id')->constrained('chat_sessions')->cascadeOnDelete();
            $table->unsignedInteger('seq');                 // thứ tự trong phiên, do kênh đánh số => gửi lại không trùng
            $table->string('role', 12);                     // user | assistant | agent
            $table->text('text');
            $table->timestamp('sent_at');
            $table->unique(['chat_session_id', 'seq']);
        });

        // Quyền mới (bản cài mới đã có từ CrmPermissions => chỉ thêm khi chưa có)
        if (Schema::hasTable('crm_permissions')) {
            DB::table('crm_permissions')->insertOrIgnore(['key' => 'chats.view', 'label' => 'Xem hội thoại chatbot', 'group' => 'Tư vấn']);
            $permId = DB::table('crm_permissions')->where('key', 'chats.view')->value('id');
            foreach (DB::table('crm_roles')->whereIn('key', ['admin', 'manager'])->pluck('id') as $roleId) {
                DB::table('crm_role_permission')->insertOrIgnore(['role_id' => $roleId, 'permission_id' => $permId]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('chat_sessions');
        DB::table('crm_permissions')->where('key', 'chats.view')->delete();
    }
};
