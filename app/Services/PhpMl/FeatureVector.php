<?php

namespace App\Services\PhpMl;

use InvalidArgumentException;

/**
 * Fixed feature schema. Explicit ordering prevents training/inference drift.
 * Never include names, contact information, sex, birthdates or approval status.
 */
final class FeatureVector
{
    public const NAMES = [
        'monthly_income',
        'household_size',
        'classification',
        'employment_status',
        'reason_length',
    ];

    public static function fromArray(array $input): array
    {
        foreach (self::NAMES as $name) {
            if (! array_key_exists($name, $input)) {
                throw new InvalidArgumentException("Missing ML feature: {$name}");
            }
        }

        foreach (['monthly_income', 'household_size', 'reason_length'] as $name) {
            if (! is_numeric($input[$name]) || ! is_finite((float) $input[$name])) {
                throw new InvalidArgumentException("Invalid numeric ML feature: {$name}");
            }
        }

        $income = (float) $input['monthly_income'];
        $household = (float) $input['household_size'];
        $length = (float) $input['reason_length'];

        if ($income < 0 || $household < 1 || $household !== floor($household)
            || $length < 0 || $length !== floor($length)) {
            throw new InvalidArgumentException('ML features are outside their permitted ranges.');
        }

        foreach (['classification', 'employment_status'] as $name) {
            if (! is_string($input[$name]) || trim($input[$name]) === ''
                || strlen($input[$name]) > 255) {
                throw new InvalidArgumentException("Invalid categorical ML feature: {$name}");
            }
        }

        return [
            $income,
            (int) $household,
            trim($input['classification']),
            trim($input['employment_status']),
            (int) $length,
        ];
    }
}
