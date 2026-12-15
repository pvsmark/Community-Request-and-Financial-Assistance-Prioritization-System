<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiTrainingRecord extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['features' => 'array', 'is_synthetic' => 'boolean'];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(BeneficiaryApplication::class, 'beneficiary_application_id');
    }

    public function review(): BelongsTo
    {
        return $this->belongsTo(HumanReviewDecision::class, 'human_review_decision_id');
    }
}
