<?php

namespace App\Services;

use App\Enums\PriorityLevel;
use App\Models\AiModel;
use App\Models\AiTrainingRecord;
use App\Services\PhpMl\ClassificationTree;
use App\Services\PhpMl\FeatureVector;
use App\Services\PhpMl\ModelCodec;
use App\Services\PhpMl\RandomForest;
use App\Services\RealTrainingDataPolicy;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Random\Engine\Mt19937;
use Random\Randomizer;
use RuntimeException;

/**
 * Train only on actual human-labelled and independently verified application records.
 * Synthetic mode is explicitly separated and never becomes real ground truth.
 */
final class AiTrainingService
{
    public function eligibleRecords(bool $demo = false): Collection
    {
        // Pick the newest snapshot FIRST: an older verified review must not
        // remain eligible after a new review has been submitted.
        $records = AiTrainingRecord::query()
            ->with(['application', 'review'])
            ->where('is_synthetic', $demo)
            ->whereHas('application', fn ($query) => $query->where('is_synthetic', $demo))
            ->orderByDesc('id')
            ->get()
            ->unique('beneficiary_application_id')
            ->filter(function (AiTrainingRecord $record) use ($demo): bool {
                if ($record->application === null || $record->review === null) {
                    return false;
                }
                if ($demo) {
                    return $record->review->reviewed_by === null;
                }
                $review = $record->review;
                if (! RealTrainingDataPolicy::eligibleApplication($record->application)
                    || $review->reviewed_by === null
                    || $review->reviewed_at === null
                    || $review->verified_by === null
                    || $review->verified_at === null
                    || $review->reviewed_by === $review->verified_by
                    || $review->verification_status !== 'Verified') {
                    return false;
                }
                return $record->target_priority_level === $review->final_priority_level
                    && strlen(trim((string) $review->reason)) >= 10;
            })
            ->values();

        return $records;
    }

    public function status(): array
    {
        $records = $this->eligibleRecords();
        $counts = array_fill_keys(PriorityLevel::values(), 0);
        foreach ($records as $record) {
            if (array_key_exists($record->target_priority_level, $counts)) {
                $counts[$record->target_priority_level]++;
            }
        }

        return [
            'eligible_verified_real_applications' => $records->count(),
            'by_priority_level' => $counts,
            'pending_verification_reviews' => \App\Models\HumanReviewDecision::query()
                ->with('application')
                ->orderByDesc('id')
                ->get()
                ->unique('beneficiary_application_id')
                ->filter(fn ($review) => $review->verification_status === 'Pending'
                    && $review->reviewed_by !== null
                    && $review->application !== null
                    && RealTrainingDataPolicy::eligibleApplication($review->application))
                ->count(),
            'synthetic_demo_training_records' => AiTrainingRecord::where('is_synthetic', true)->count(),
        ];
    }

    /**
     * Writes a deidentified JSONL dataset to private local storage.
     * No real dataset or identifying application details are ever committed to Git.
     */
    public function exportVerified(): array
    {
        $records = $this->eligibleRecords(false);
        if ($records->isEmpty()) {
            throw new RuntimeException('No independently verified real priority labels are available to export.');
        }

        $directory = storage_path('app/private/ml/datasets');
        $this->ensureDirectory($directory);
        $filename = 'verified-real-' . now()->format('Ymd-His') . '-'
            . bin2hex(random_bytes(3)) . '.jsonl';
        $target = $directory . DIRECTORY_SEPARATOR . $filename;
        $handle = fopen($target, 'xb');
        if ($handle === false) {
            throw new RuntimeException('Could not create a private training dataset file.');
        }
        @chmod($target, 0600);
        try {
            foreach ($records as $record) {
                $line = json_encode([
                    'features' => array_combine(
                        FeatureVector::NAMES,
                        FeatureVector::fromArray($record->features)
                    ),
                    'label' => $record->target_priority_level,
                    'verified' => true,
                ], JSON_THROW_ON_ERROR);
                if (fwrite($handle, $line . "\n") === false) {
                    throw new RuntimeException('Could not write the private dataset.');
                }
            }
        } finally {
            fclose($handle);
        }

        return ['file' => $target, 'count' => $records->count()];
    }

    public function train(bool $demo = false): array
    {
        if ($demo && ! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Synthetic training is restricted to local/testing environments.');
        }

        $records = $this->eligibleRecords($demo);
        $min = max($demo ? 20 : 100, (int) config('ai.min_training_records'));
        if ($records->count() < $min) {
            throw new RuntimeException($demo
                ? "Only {$records->count()} synthetic samples available; {$min} required."
                : "Only {$records->count()} independently verified real labels available; {$min} required. Run php artisan ai:training-status.");
        }

        $counts = $records->countBy('target_priority_level');
        if ($demo) {
            if ($counts->count() < 2 || $counts->contains(fn ($count) => $count < 4)) {
                throw new RuntimeException('Synthetic tests require at least two classes, four examples per represented class.');
            }
        } else {
            // All four classes must be represented for operational four-level ranking.
            $expected = PriorityLevel::values();
            if ($counts->count() !== count($expected)
                || collect($expected)->contains(fn ($label) => ($counts[$label] ?? 0) < 10)) {
                throw new RuntimeException('Real training requires all four priority levels and at least ten verified examples per level.');
            }
        }

        $groups = [];
        foreach ($records as $record) {
            if (! in_array($record->target_priority_level, PriorityLevel::values(), true)) {
                throw new RuntimeException('An invalid priority label was found.');
            }
            $sample = FeatureVector::fromArray($record->features);
            $groups[$record->target_priority_level][] = [
                'sample' => $sample,
                'label' => $record->target_priority_level,
            ];
        }

        // Deterministic stratified holdout: one application cannot appear in both splits.
        $rng = new Randomizer(new Mt19937(42));
        $trainRows = $validationRows = [];
        foreach ($groups as $group) {
            $group = $rng->shuffleArray($group);
            $validationCount = max(1, (int) floor(count($group) * 0.25));
            foreach ($group as $index => $row) {
                if ($index < $validationCount) {
                    $validationRows[] = $row;
                } else {
                    $trainRows[] = $row;
                }
            }
        }

        $trainX = array_column($trainRows, 'sample');
        $trainY = array_column($trainRows, 'label');
        $validX = array_column($validationRows, 'sample');
        $validY = array_column($validationRows, 'label');
        $allX = $records->map(fn (AiTrainingRecord $record) => FeatureVector::fromArray($record->features))->all();
        $allY = $records->pluck('target_priority_level')->all();

        $directory = storage_path('app/private/ml/models');
        $this->ensureDirectory($directory);
        $version = now()->format('YmdHis') . '_' . bin2hex(random_bytes(4));
        $results = [];
        $artifacts = [];

        foreach (['decision_tree', 'random_forest'] as $type) {
            $candidate = $this->makeClassifier($type);
            $candidate->train($trainX, $trainY);

            $predicted = array_map(
                fn ($sample) => $this->predictLabel($candidate->probabilities($sample)),
                $validX
            );

            $metrics = $this->measure($validY, $predicted);

            // Refit the deployment artifact after holdout evaluation.
            $candidate = $this->makeClassifier($type);
            $candidate->train($allX, $allY);

            $filename = $type . '_' . $version . ($demo ? '_demo' : '_real') . '.json';
            $path = $directory . DIRECTORY_SEPARATOR . $filename;
            $temporary = $path . '.tmp-' . bin2hex(random_bytes(4));
            $encoding = ModelCodec::encode($type, $candidate->export(), $demo);
            if (file_put_contents($temporary, $encoding, LOCK_EX) === false || ! rename($temporary, $path)) {
                @unlink($temporary);
                throw new RuntimeException('Unable to save PHP model artifact.');
            }
            @chmod($path, 0600);
            $artifacts[$type] = $filename;
            $results[] = [
                'model_type' => $type,
                'model_file' => $filename,
                'accuracy' => round($metrics['accuracy'], 4),
                'macro_f1' => round($metrics['macro_f1'], 4),
                'training_count' => count($allY),
                'validation_count' => count($validY),
                'per_class_recall' => $metrics['per_class_recall'],
            ];
        }

        usort($results, static fn ($a, $b) =>
            ($b['macro_f1'] <=> $a['macro_f1'])
            ?: ($b['accuracy'] <=> $a['accuracy'])
            ?: strcmp($a['model_type'], $b['model_type'])
        );
        $selected = $results[0]['model_type'];

        DB::transaction(function () use ($records, $results, $selected, $demo, $version): void {
            // Candidate real models are never deployed by the training command.
            // Preserve any previously reviewed active real model until Admin authorizes a replacement.
            // Retraining produces an inactive candidate for BOTH data sources.
            // A previously authorized sandbox or real model keeps running until
            // an Admin explicitly selects its replacement.
            foreach ($results as $model) {
                AiModel::create([
                    'model_type' => $model['model_type'],
                    'version' => $version,
                    'model_file' => $model['model_file'],
                    'accuracy' => $model['accuracy'],
                    'macro_f1' => $model['macro_f1'],
                    'training_count' => $model['training_count'],
                    'validation_count' => $model['validation_count'],
                    'is_demo' => $demo,
                    'is_approved' => false,
                    'is_sandbox_approved' => false,
                    'is_active' => false,
                    'trained_at' => now(),
                ]);
            }
            AiTrainingRecord::whereIn('id', $records->pluck('id'))
                ->update(['training_batch' => $version]);
        });

        return [
            'version' => $version,
            'engine' => 'PHP CART + Random Forest (no Python)',
            'dataset_source' => $demo ? 'synthetic_test_only' : 'independently_verified_real_applications',
            'selected_model_type' => $selected,
            'label_counts' => $counts->all(),
            'models' => $results,
            'advisory_only' => true,
        ];
    }

    private function ensureDirectory(string $directory): void
    {
        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new RuntimeException('Unable to create private ML storage directory.');
        }
    }

    private function makeClassifier(string $type): ClassificationTree|RandomForest
    {
        return $type === 'decision_tree'
            ? new ClassificationTree(maxDepth: 6, minLeaf: 3)
            : new RandomForest(estimators: 60, maxDepth: 8, minLeaf: 3);
    }

    private function predictLabel(array $probabilities): string
    {
        arsort($probabilities);
        return (string) array_key_first($probabilities);
    }

    private function measure(array $actual, array $predicted): array
    {
        $total = count($actual);
        $correct = 0;
        $labels = array_unique($actual);
        $f1 = $recalls = [];
        foreach ($actual as $i => $label) {
            if ($label === $predicted[$i]) {
                $correct++;
            }
        }
        foreach ($labels as $label) {
            $tp = $fp = $fn = 0;
            foreach ($actual as $i => $truth) {
                $guess = $predicted[$i];
                if ($truth === $label && $guess === $label) {
                    $tp++;
                } elseif ($truth !== $label && $guess === $label) {
                    $fp++;
                } elseif ($truth === $label && $guess !== $label) {
                    $fn++;
                }
            }
            $precision = $tp + $fp > 0 ? $tp / ($tp + $fp) : 0;
            $recall = $tp + $fn > 0 ? $tp / ($tp + $fn) : 0;
            $recalls[$label] = round($recall, 4);
            $f1[] = $precision + $recall > 0
                ? 2 * $precision * $recall / ($precision + $recall)
                : 0;
        }
        return [
            'accuracy' => $total ? $correct / $total : 0,
            'macro_f1' => $f1 ? array_sum($f1) / count($f1) : 0,
            'per_class_recall' => $recalls,
        ];
    }
}
