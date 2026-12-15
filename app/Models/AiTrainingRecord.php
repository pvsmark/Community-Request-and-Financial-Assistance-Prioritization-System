<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiTrainingRecord extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'monthly_income' => 'decimal:2',
            'household_size' => 'integer',
            'reason_length' => 'integer',
            'target_priority_score' => 'decimal:2',
            'is_included_in_training' => 'boolean',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(BeneficiaryApplication::class, 'beneficiary_application_id');
    }

    public function humanReviewDecision(): BelongsTo
    {
        return $this->belongsTo(HumanReviewDecision::class);
    }
}
