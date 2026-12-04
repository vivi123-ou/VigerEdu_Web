<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Một lần tải lên file Excel dữ liệu bang + trường (sheet DM_KHU_VUC, DM_TRUONG) cho viger_chatbot.
 * Chỉ một bản is_active; chatbot tải bản đó qua GET /api/v1/chatbot/catalog.
 */
class ChatbotCatalogFile extends Model
{
    public const DISK = 'local';

    public const DIRECTORY = 'chatbot-catalog';

    protected $fillable = ['original_name', 'path', 'size', 'sha256', 'region_count', 'school_count', 'note', 'is_active', 'uploaded_by'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'size' => 'integer',
            'region_count' => 'integer',
            'school_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::deleted(fn (self $file) => Storage::disk(self::DISK)->delete($file->path));
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public static function current(): ?self
    {
        return static::where('is_active', true)->latest('id')->first();
    }

    /** Đặt bản này làm bản chatbot dùng (bỏ chọn các bản khác). */
    public function activate(): void
    {
        DB::transaction(function () {
            static::whereKeyNot($this->getKey())->update(['is_active' => false]);
            $this->forceFill(['is_active' => true])->save();
        });
    }

    public function absolutePath(): string
    {
        return Storage::disk(self::DISK)->path($this->path);
    }
}
