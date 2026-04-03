<?php

namespace Concept24\NovaAiStudio\Models;

use Illuminate\Database\Eloquent\Model;

class AiStudioLog extends Model
{
    // Action type constants
    const ACTION_TEXT_GENERATION  = 'text_generation';

    const ACTION_TEXT_TRANSLATION = 'text_translation';

    const ACTION_CHAT             = 'chat';

    const ACTION_IMAGE_GENERATION = 'image_generation';

    const ACTION_VISION_ANALYSIS  = 'vision_analysis';

    const ACTION_VIDEO_GENERATION = 'video_generation';

    protected $table = 'nova_ai_studio_logs';

    protected $fillable = [
        'cost',
        'credit_left',
        'action_type',
        'model_llm',
        'user_id',
        'user_email',
    ];

    protected function casts(): array
    {
        return [
            'cost'        => 'float',
            'credit_left' => 'float',
        ];
    }
}
