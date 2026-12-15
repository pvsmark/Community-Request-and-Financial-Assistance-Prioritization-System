<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HumanReviewDecision extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'final_priority_score' => 'decimal:2',
            'is_override' => 'boolean',
            'reviewed_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(BeneficiaryApplication::class, 'beneficiary_application_id');
    }

    public function recommendation(): BelongsTo
    {
        return $this->belongsTo(AiPriorityRecommendation::class, 'ai_priority_recommendation_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function trainingRecords(): HasMany
    {
        return $this->hasMany(AiTrainingRecord::class, 'human_review_decision_id');
    }
}
