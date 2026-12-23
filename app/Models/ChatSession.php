<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class ChatSession extends Model
{
    protected $fillable = [
        'user_id', 'title', 'model', 'ai_persona_id', 'system_prompt',
        'temperature', 'top_p', 'num_ctx', 'max_tokens',
    ];

    protected function casts(): array
    {
        return [
            'temperature' => 'float',
            'top_p' => 'float',
            'num_ctx' => 'integer',
            'max_tokens' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (ChatSession $session) {
            if (empty($session->model) && Schema::hasColumn('chat_sessions', 'model')) {
                $session->model = $session->persona?->default_model ?: config('llm.chat_model');
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function persona(): BelongsTo
    {
        return $this->belongsTo(AiPersona::class, 'ai_persona_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class);
    }
}