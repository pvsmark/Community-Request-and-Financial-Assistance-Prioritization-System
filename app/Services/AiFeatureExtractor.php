<?php

namespace App\Services;

use App\Models\BeneficiaryApplication;

/**
 * Only attributes that are necessary for prioritization.
 * Excludes identity, contact data, gender and date of birth.
 */
class AiFeatureExtractor
{
    public function extract(BeneficiaryApplication $application): array
    {
        $application->loadMissing('classification');

        return [
            'monthly_income' => max(0, (float) $application->monthly_income),
            'household_size' => max(1, (int) $application->household_size),
            'classification' => $application->classification?->name ?: 'Unknown',
            'employment_status' => $application->employment_status ?: 'Unknown',
            'reason_length' => mb_strlen((string) ($application->reason_for_assistance ?? '')),
        ];
    }
}
