<?php

namespace App\Services;

use App\Enums\PriorityLevel;
use App\Models\HumanReviewDecision;

/**
 * Phase 1 policy for selecting human-labelled examples in future ML training.
 * Approval/rejection is NOT a priority-level label.
 */
class AiTrainingEligibility
{
    public function eligible(HumanReviewDecision $review): bool
    {
        return $review->reviewed_by !== null
            && $review->reviewed_at !== null
            && in_array($review->final_priority_level, PriorityLevel::values(), true)
            && (! $review->is_override || filled($review->override_reason));
    }
}
