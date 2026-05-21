<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nova_ai_studio_prompts', function (Blueprint $table) {
            $table->boolean('for_image')->default(false)->after('for_vision');
            $table->index(['user_id', 'for_image']);
        });
    }

    public function down(): void
    {
        Schema::table('nova_ai_studio_prompts', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'for_image']);
            $table->dropColumn('for_image');
        });
    }
};
