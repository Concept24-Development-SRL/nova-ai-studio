<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nova_ai_studio_logs', function (Blueprint $table) {
            $table->id();

            // Financial data
            $table->decimal('cost', 12, 8)->default(0)->comment('Cost in USD for this operation');
            $table->decimal('credit_left', 12, 4)->nullable()->comment('OpenRouter credits remaining after this operation');

            // Operation metadata
            $table->string('action_type', 50)->comment('text_generation|text_translation|chat|image_generation|vision_analysis');
            $table->string('model_llm', 200)->comment('OpenRouter model ID used');

            // User context
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('user_email', 255)->nullable();

            $table->timestamps();

            // Indexes for common queries (cost reports, per-user history)
            $table->index(['user_id', 'created_at']);
            $table->index(['action_type', 'created_at']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nova_ai_studio_logs');
    }
};
