<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
            'trained_at' => 'datetime',
        ];
    }

    public function recommendations(): HasMany
    {
        return $this->hasMany(AiPriorityRecommendation::class);
    }
}
