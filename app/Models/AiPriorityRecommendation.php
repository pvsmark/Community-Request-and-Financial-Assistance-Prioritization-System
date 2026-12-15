<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiPriorityRecommendation extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'predicted_priority_score' => 'decimal:2',
            'confidence_score' => 'decimal:4',
            'main_factors' => 'array',
            'input_features' => 'array',
            'model_output' => 'array',
            'generated_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(BeneficiaryApplication::class, 'beneficiary_application_id');
    }

    public function aiModel(): BelongsTo
    {
        return $this->belongsTo(AiModel::class);
    }

    public function humanReviewDecisions(): HasMany
    {
        return $this->hasMany(HumanReviewDecision::class, 'ai_priority_recommendation_id');
    }
}
