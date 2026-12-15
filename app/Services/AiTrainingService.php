<?php

namespace App\Services;

use App\Enums\PriorityLevel;
use App\Models\AiModel;
use App\Models\AiTrainingRecord;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

class AiTrainingService
{
    /**
     * Normal mode trains ONLY from real human-reviewed, non-synthetic records.
     * Demo mode is an explicit local-only opt-in and never mixes with real labels.
     */
    public function train(bool $demo = false): array
    {
        if ($demo && ! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Synthetic training is permitted only in local/testing environments.');
        }

        $query = AiTrainingRecord::query()
            ->where('is_synthetic', $demo)
            ->whereHas('application', fn ($application) => $application->where('is_synthetic', $demo));

        if ($demo) {
            $query->whereHas('review', fn ($review) => $review->whereNull('reviewed_by'));
        } else {
            $query->whereHas('review', fn ($review) => $review->whereNotNull('reviewed_by'));
        }

        $records = $query->orderByDesc('id')
            ->get()
            ->unique('beneficiary_application_id')
            ->values();

        $minimum = max(20, (int) config('ai.min_training_records'));
        if ($records->count() < $minimum) {
            throw new RuntimeException(
                ($demo
                    ? "Not enough synthetic demo examples: {$records->count()} available; {$minimum} required. Run php artisan db:seed --class=DemoAiTrainingSeeder."
                    : "Not enough human-labelled examples: {$records->count()} available; {$minimum} required.")
            );
        }

        $counts = $records->countBy('target_priority_level');
        if ($counts->count() < 2 || $counts->contains(fn ($count) => $count < 3)) {
            throw new RuntimeException(
                'Training requires at least two priority labels, with three or more examples of each.'
            );
        }

        foreach ($records as $record) {
            if (! in_array($record->target_priority_level, PriorityLevel::values(), true)) {
                throw new RuntimeException('Invalid human-reviewed priority label in training records.');
            }
        }

        $directory = storage_path('app/private/ml/models');
        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new RuntimeException('Unable to create the private model storage directory.');
        }

        $input = tempnam(sys_get_temp_dir(), 'ai-training-');
        if ($input === false) {
            throw new RuntimeException('Unable to create a temporary training dataset.');
        }

        try {
            $lines = $records->map(static function (AiTrainingRecord $record): string {
                return json_encode([
                    'features' => $record->features,
                    'label' => $record->target_priority_level,
                ], JSON_THROW_ON_ERROR);
            })->implode("\n");

            if (file_put_contents($input, $lines . "\n") === false) {
                throw new RuntimeException('Unable to write the temporary training dataset.');
            }

            $process = new Process([
                (string) config('ai.python'),
                base_path('ml/priority_model.py'),
                'train',
                '--input',
                $input,
                '--output-dir',
                $directory,
            ]);
            $process->setTimeout(180);
            try {
                $process->run();
            } catch (Throwable $exception) {
                throw new RuntimeException('Python could not be started. Check AI_PYTHON_EXECUTABLE.', 0, $exception);
            }

            if (! $process->isSuccessful()) {
                throw new RuntimeException(
                    'Python training failed: ' . trim($process->getErrorOutput())
                );
            }

            $report = json_decode($process->getOutput(), true, 512, JSON_THROW_ON_ERROR);
            $models = $report['models'] ?? null;
            $selected = $report['selected_model_type'] ?? null;
            $version = $report['version'] ?? null;
            if (! is_array($models) || count($models) !== 2 ||
                ! is_string($version) || ! preg_match('/\A[A-Za-z0-9_]+\z/D', $version) ||
                ! in_array($selected, ['decision_tree', 'random_forest'], true)) {
                throw new RuntimeException('Python returned invalid model training metadata.');
            }

            $types = array_column($models, 'model_type');
            sort($types);
            if ($types !== ['decision_tree', 'random_forest']) {
                throw new RuntimeException('Both required algorithms must be trained.');
            }

            DB::transaction(function () use ($models, $selected, $version, $records, $directory, $demo): void {
                foreach ($models as $model) {
                    $filename = $model['model_file'] ?? '';
                    if (! is_string($filename) ||
                        ! preg_match('/\A[A-Za-z0-9_-]+\.joblib\z/D', $filename) ||
                        ! is_file($directory . DIRECTORY_SEPARATOR . $filename)) {
                        throw new RuntimeException('Model artifact is missing or has an invalid filename.');
                    }
                }

                AiModel::query()->where('is_demo', $demo)->where('is_active', true)->update(['is_active' => false]);
                foreach ($models as $model) {
                    AiModel::create([
                        'model_type' => $model['model_type'],
                        'version' => $version,
                        'model_file' => $model['model_file'],
                        'accuracy' => $model['accuracy'],
                        'macro_f1' => $model['macro_f1'],
                        'training_count' => $model['training_count'],
                        'validation_count' => $model['validation_count'],
                        'is_active' => $model['model_type'] === $selected,
                        'is_demo' => $demo,
                        'trained_at' => now(),
                    ]);
                }

                AiTrainingRecord::query()->whereIn('id', $records->pluck('id'))
                    ->update(['training_batch' => $version]);
            });

            return $report;
        } finally {
            @unlink($input);
        }
    }
}
