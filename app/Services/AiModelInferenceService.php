<?php

namespace App\Services;

use App\Enums\PriorityLevel;
use App\Models\AiModel;
use App\Models\AiPriorityRecommendation;
use App\Models\BeneficiaryApplication;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

class AiModelInferenceService
{
    public function recommend(BeneficiaryApplication $application, AiFeatureExtractor $extractor): AiPriorityRecommendation
    {
        if (! config('ai.enabled')) {
            throw new RuntimeException('ML inference is disabled. Train and validate a model, then set AI_ML_ENABLED=true.');
        }

        $demoMode = (bool) config('ai.demo_mode', false);

        if ($demoMode && ! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Synthetic demo predictions are permitted only in local/testing environments.');
        }

        if ($demoMode !== (bool) $application->is_synthetic) {
            throw new RuntimeException($demoMode
                ? 'Demo model predictions are restricted to synthetic sample applications.'
                : 'Synthetic applications cannot be scored using operational models.');
        }

        $model = AiModel::query()
            ->where('is_demo', $demoMode)
            ->where('is_active', true)
            ->latest('trained_at')
            ->first();
        if (! $model) {
            throw new RuntimeException($demoMode
                ? 'No active synthetic demo model. Run php artisan ai:train-priority --demo.'
                : 'No real human-labelled priority model is active. Run php artisan ai:train-priority.');
        }

        if (! preg_match('/\A[A-Za-z0-9_-]+\.joblib\z/D', $model->model_file)) {
            throw new RuntimeException('The active model artifact has an invalid filename.');
        }

        $filename = storage_path('app/private/ml/models/' . $model->model_file);
        if (! is_file($filename)) {
            throw new RuntimeException('The active model file is unavailable.');
        }

        $features = $extractor->extract($application);
        $process = new Process([
            (string) config('ai.python'),
            base_path('ml/priority_model.py'),
            'predict',
            '--model',
            $filename,
        ]);
        $process->setInput(json_encode($features, JSON_THROW_ON_ERROR));
        $process->setTimeout(15);

        try {
            $process->run();
        } catch (Throwable $exception) {
            throw new RuntimeException('Python inference is unavailable. Check the configured Python environment.', 0, $exception);
        }

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Trained-model prediction failed. Check the model and Python environment.');
        }

        $result = json_decode($process->getOutput(), true, 512, JSON_THROW_ON_ERROR);
        $level = $result['priority_level'] ?? '';
        $confidence = $result['confidence'] ?? null;
        if (! in_array($level, PriorityLevel::values(), true) ||
            ! is_numeric($confidence) || $confidence < 0 || $confidence > 1 ||
            ! is_array($result['class_probabilities'] ?? null) ||
            ! is_array($result['factors_used'] ?? null)) {
            throw new RuntimeException('Trained-model output did not pass validation.');
        }

        return AiPriorityRecommendation::create([
            'beneficiary_application_id' => $application->id,
            'ai_model_id' => $model->id,
            'predicted_priority_level' => $level,
            'confidence' => round((float) $confidence, 4),
            'input_features' => $features,
            'class_probabilities' => $result['class_probabilities'],
            'factors_used' => $result['factors_used'],
            'generated_at' => now(),
        ]);
    }
}
