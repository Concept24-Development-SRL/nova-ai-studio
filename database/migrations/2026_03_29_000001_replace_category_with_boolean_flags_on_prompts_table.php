<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nova_ai_studio_prompts', function (Blueprint $table) {
            $table->boolean('for_chat')->default(true)->after('content');
            $table->boolean('for_text')->default(true)->after('for_chat');
            $table->boolean('for_vision')->default(false)->after('for_text');
        });

        // Migrate existing category data
        DB::table('nova_ai_studio_prompts')->where('category', 'chat')->update([
            'for_chat' => true, 'for_text' => false, 'for_vision' => false,
        ]);
        DB::table('nova_ai_studio_prompts')->where('category', 'text')->update([
            'for_chat' => false, 'for_text' => true, 'for_vision' => false,
        ]);
        DB::table('nova_ai_studio_prompts')->where('category', 'both')->update([
            'for_chat' => true, 'for_text' => true, 'for_vision' => false,
        ]);

        Schema::table('nova_ai_studio_prompts', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'category']);
            $table->dropIndex(['is_shared', 'category']);
            $table->dropColumn('category');

            $table->index(['user_id', 'for_chat']);
            $table->index(['user_id', 'for_text']);
            $table->index(['user_id', 'for_vision']);
            $table->index(['is_shared']);
        });
    }

    public function down(): void
    {
        Schema::table('nova_ai_studio_prompts', function (Blueprint $table) {
            $table->string('category', 20)->default('both')->after('content');
        });

        DB::table('nova_ai_studio_prompts')
            ->where('for_chat', true)->where('for_text', true)
            ->update(['category' => 'both']);
        DB::table('nova_ai_studio_prompts')
            ->where('for_chat', true)->where('for_text', false)
            ->update(['category' => 'chat']);
        DB::table('nova_ai_studio_prompts')
            ->where('for_chat', false)->where('for_text', true)
            ->update(['category' => 'text']);

        Schema::table('nova_ai_studio_prompts', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'for_chat']);
            $table->dropIndex(['user_id', 'for_text']);
            $table->dropIndex(['user_id', 'for_vision']);
            $table->dropIndex(['is_shared']);
            $table->dropColumn(['for_chat', 'for_text', 'for_vision']);

            $table->index(['user_id', 'category']);
            $table->index(['is_shared', 'category']);
        });
    }
};
