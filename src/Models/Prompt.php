<?php

namespace Concept24\NovaAiStudio\Models;

use Illuminate\Database\Eloquent\Model;

class Prompt extends Model
{
    protected $table = 'nova_ai_studio_prompts';

    protected $fillable = [
        'user_id',
        'title',
        'content',
        'for_chat',
        'for_text',
        'for_vision',
        'for_image',
        'is_shared',
    ];

    protected function casts(): array
    {
        return [
            'for_chat'   => 'boolean',
            'for_text'   => 'boolean',
            'for_vision' => 'boolean',
            'for_image'  => 'boolean',
            'is_shared'  => 'boolean',
        ];
    }

    public function scopeVisibleTo($query, int $userId)
    {
        return $query->where('user_id', $userId)->orWhere('is_shared', true);
    }

    public function scopeForChat($query)
    {
        return $query->where('for_chat', true);
    }

    public function scopeForText($query)
    {
        return $query->where('for_text', true);
    }

    public function scopeForVision($query)
    {
        return $query->where('for_vision', true);
    }

    public function scopeForImage($query)
    {
        return $query->where('for_image', true);
    }
}
