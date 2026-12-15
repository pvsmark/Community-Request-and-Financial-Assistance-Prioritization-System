<?php

namespace App\Services;

use App\Models\BeneficiaryApplication;

/**
 * Excludes seeded tutorial accounts and any synthetic records from operational training.
 * A valid record must also have two distinct human reviewers (see AiTrainingService).
 */
final class RealTrainingDataPolicy
{
    public static function eligibleApplication(BeneficiaryApplication $application): bool
    {
        $email = strtolower(trim((string) $application->email));
        return ! $application->is_synthetic
            // An applicant may legitimately have no email address.
            && ($email === '' || (
                filter_var($email, FILTER_VALIDATE_EMAIL) !== false
                && ! str_ends_with($email, '.test')
                && ! str_ends_with($email, '.invalid')
                && ! str_ends_with($email, '.example')
            ));
    }
}
