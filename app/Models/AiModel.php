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
            'precision_score' => 'decimal:4',
            'recall_score' => 'decimal:4',
            'f1_score' => 'decimal:4',
            'training_records_count' => 'integer',
            'trained_at' => 'datetime',
        ];
    }

    public function recommendations(): HasMany
    {
        return $this->hasMany(AiPriorityRecommendation::class);
    }
}
