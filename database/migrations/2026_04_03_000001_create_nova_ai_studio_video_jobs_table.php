<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nova_ai_studio_video_jobs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('user_email', 255)->nullable();
            $table->string('openrouter_job_id', 100);
            $table->string('model', 200);
            $table->text('prompt');
            $table->string('status', 20)->default('pending');
            $table->text('video_url')->nullable();
            $table->text('error')->nullable();
            $table->decimal('cost', 12, 8)->nullable();
            $table->unsignedSmallInteger('duration')->nullable();
            $table->string('resolution', 10)->nullable();
            $table->string('aspect_ratio', 10)->nullable();
            $table->boolean('generate_audio')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index('openrouter_job_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nova_ai_studio_video_jobs');
    }
};
