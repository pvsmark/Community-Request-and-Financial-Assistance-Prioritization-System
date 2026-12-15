<?php

namespace App\Services\PhpMl;

use App\Enums\PriorityLevel;
use InvalidArgumentException;
use RuntimeException;

/** Safe JSON artifacts. Does not unserialize PHP objects or run external programs. */
final class ModelCodec
{
    public const FORMAT = 'community-priority-php-v1';

    public static function encode(string $modelType, array $model, bool $demo): string
    {
        if (! in_array($modelType, ['decision_tree', 'random_forest'], true)) {
            throw new InvalidArgumentException('Unknown PHP classifier type.');
        }
        return json_encode([
            'format' => self::FORMAT,
            'type' => $modelType,
            'demo' => $demo,
            'features' => FeatureVector::NAMES,
            'model' => $model,
        ], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT);
    }

    public static function predict(string $json, string $expectedType, bool $demo, array $features): array
    {
        $artifact = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($artifact) || ($artifact['format'] ?? null) !== self::FORMAT
            || ($artifact['type'] ?? null) !== $expectedType
            || ($artifact['demo'] ?? null) !== $demo
            || ($artifact['features'] ?? null) !== FeatureVector::NAMES
            || ! is_array($artifact['model'] ?? null)) {
            throw new RuntimeException('Model artifact is not a compatible PHP priority classifier.');
        }

        $classifier = match ($expectedType) {
            'decision_tree' => ClassificationTree::fromExport($artifact['model']),
            'random_forest' => RandomForest::fromExport($artifact['model']),
            default => throw new RuntimeException('Unknown model type.'),
        };

        $probabilities = $classifier->probabilities(FeatureVector::fromArray($features));
        $allowed = PriorityLevel::values();
        $bestLabel = null;
        $bestProbability = -1.0;
        $sum = 0.0;
        foreach ($probabilities as $label => $probability) {
            if (! in_array($label, $allowed, true) || ! is_numeric($probability)
                || ! is_finite((float) $probability) || $probability < 0 || $probability > 1) {
                throw new RuntimeException('Model returned invalid class probabilities.');
            }
            $sum += (float) $probability;
            if ($probability > $bestProbability) {
                $bestProbability = (float) $probability;
                $bestLabel = $label;
            }
        }
        if ($bestLabel === null || abs($sum - 1) > 0.01) {
            throw new RuntimeException('Model probabilities do not sum to one.');
        }

        return [
            'priority_level' => $bestLabel,
            'confidence' => round($bestProbability, 4),
            'class_probabilities' => array_map(
                static fn ($value): float => round((float) $value, 4), $probabilities
            ),
            'factors_used' => FeatureVector::NAMES,
        ];
    }
}
