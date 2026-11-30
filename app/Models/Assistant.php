<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Assistant extends Model
{
    public const TONES = [
        'friendly' => 'Friendly',
        'professional' => 'Professional',
        'casual' => 'Casual',
        'formal' => 'Formal',
        'enthusiastic' => 'Enthusiastic',
        'concise' => 'Concise',
    ];

    public const EFFORTS = [
        'low' => 'Low (fastest, cheapest)',
        'medium' => 'Medium (balanced)',
        'high' => 'High (most thorough)',
    ];

    protected $fillable = [
        'name', 'system_prompt', 'tone', 'temperature', 'max_tokens', 'effort', 'model',
    ];

    protected function casts(): array
    {
        return [
            'temperature' => 'float',
            'max_tokens' => 'integer',
            'published_config' => 'array',
            'published_at' => 'datetime',
        ];
    }

    /** The settings that define how the assistant behaves. */
    public function config(): array
    {
        return $this->only(['name', 'system_prompt', 'tone', 'temperature', 'max_tokens', 'effort', 'model']);
    }

    public function publish(): void
    {
        $this->published_config = $this->config();
        $this->published_at = now();
        $this->status = 'published';
        $this->save();
    }

    /** True when the draft differs from what was last published. */
    public function hasUnpublishedChanges(): bool
    {
        return $this->published_config !== null && $this->published_config != $this->config();
    }
}
