<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            if (! Schema::hasColumn('posts', 'slug_en')) {
                $table->string('slug_en', 500)->nullable()->unique()->after('slug');
            }
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            if (Schema::hasColumn('posts', 'slug_en')) {
                $table->dropUnique(['slug_en']);
                $table->dropColumn('slug_en');
            }
        });
    }
};

