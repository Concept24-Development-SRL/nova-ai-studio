<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nova_ai_studio_prompts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('title', 255);
            $table->text('content');
            $table->string('category', 20)->default('both');
            $table->boolean('is_shared')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'category']);
            $table->index(['is_shared', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nova_ai_studio_prompts');
    }
};
