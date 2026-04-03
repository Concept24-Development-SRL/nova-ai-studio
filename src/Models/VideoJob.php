<?php

namespace Concept24\NovaAiStudio\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class VideoJob extends Model
{
    protected $table = 'nova_ai_studio_video_jobs';

    protected $fillable = [
        'user_id',
        'user_email',
        'openrouter_job_id',
        'model',
        'prompt',
        'status',
        'video_url',
        'error',
        'cost',
        'duration',
        'resolution',
        'aspect_ratio',
        'generate_audio',
    ];

    protected function casts(): array
    {
        return [
            'cost'           => 'float',
            'duration'       => 'integer',
            'generate_audio' => 'boolean',
        ];
    }

    /**
     * Filter jobs for a specific user.
     */
    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Filter jobs that are still processing (pending or in_progress).
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', ['pending', 'in_progress']);
    }
}