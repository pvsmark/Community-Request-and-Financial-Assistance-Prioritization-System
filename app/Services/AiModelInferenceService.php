<?php

namespace App\Services;

use App\Models\AiModel;
use App\Models\AiPriorityRecommendation;
use App\Models\BeneficiaryApplication;
use App\Services\PhpMl\ModelCodec;
use RuntimeException;

final class AiModelInferenceService
{
    public function recommend(
        BeneficiaryApplication $application,
        AiFeatureExtractor $extractor
    ): AiPriorityRecommendation {
        if (! config('ai.enabled')) {
            throw new RuntimeException('ML inference is disabled pending model and label validation.');
        }

        // Production applications always use real, independently reviewed models.
        // The synthetic path exists solely for internal automated functionality tests.
        $demo = (bool) $application->is_synthetic;
        if ($demo && (! config('ai.demo_mode') || ! app()->environment(['local', 'testing']))) {
            throw new RuntimeException('Synthetic model inference is restricted to internal test mode.');
        }

        $modelQuery = AiModel::query()
            ->where('is_demo', $demo)
            ->where('is_active', true);
        if (! $demo) {
            $modelQuery->where('is_approved', true);
        } else {
            $modelQuery->where('is_sandbox_approved', true);
        }

        $model = $modelQuery->latest('trained_at')->first();

        if (! $model) {
            throw new RuntimeException($demo
                ? 'Train a PHP demo model with php artisan ai:train-priority --demo.'
                : 'No reviewed model has been authorized for advisory use. See AI Model Governance.');
        }

        if (! preg_match('/\A(?:decision_tree|random_forest)_[A-Za-z0-9_]+_(?:real|demo)\.json\z/D', $model->model_file)) {
            throw new RuntimeException(
                'The active model uses an old Python artifact or invalid filename. Retrain using PHP.'
            );
        }

        $path = storage_path('app/private/ml/models/' . $model->model_file);
        if (! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException('The saved PHP model artifact is missing.');
        }

        $json = file_get_contents($path);
        if ($json === false || strlen($json) > 100_000_000) {
            throw new RuntimeException('The model artifact is missing or unexpectedly large.');
        }

        $result = ModelCodec::predict($json, $model->model_type, $demo, $extractor->extract($application));

        return AiPriorityRecommendation::create([
            'beneficiary_application_id' => $application->id,
            'ai_model_id' => $model->id,
            'predicted_priority_level' => $result['priority_level'],
            'confidence' => $result['confidence'],
            'input_features' => $extractor->extract($application),
            'class_probabilities' => $result['class_probabilities'],
            'factors_used' => $result['factors_used'],
            'generated_at' => now(),
        ]);
    }
}
