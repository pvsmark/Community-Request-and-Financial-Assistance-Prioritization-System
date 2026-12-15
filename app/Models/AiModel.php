<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiModel extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'accuracy' => 'decimal:4',
            'macro_f1' => 'decimal:4',
            'is_active' => 'boolean',
            'is_demo' => 'boolean',
            'is_approved' => 'boolean',
            'approved_at' => 'datetime',
            'trained_at' => 'datetime',
        ];
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function recommendations(): HasMany
    {
        return $this->hasMany(AiPriorityRecommendation::class);
    }
}
