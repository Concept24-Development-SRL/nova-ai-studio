<?php

namespace Concept24\NovaAiStudio\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    protected $table = 'nova_ai_studio_messages';

    protected $fillable = [
        'conversation_id',
        'role',
        'content',
        'display_text',
    ];

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }
}
