<?php

use App\Services\AiTrainingService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('ai:training-status', function (AiTrainingService $trainer) {
    $report = $trainer->status();
    $this->info('Real priority-training dataset status (NOT generated or demo labels):');
    $this->line('Independently verified, eligible real applications: ' . $report['eligible_verified_real_applications']);
    foreach ($report['by_priority_level'] as $level => $count) {
        $this->line("  {$level}: {$count}");
    }
    $this->line('Human reviews pending independent verification: ' . $report['pending_verification_reviews']);
    $this->line('Synthetic demo records excluded: ' . $report['synthetic_demo_training_records']);
    $this->warn('Never treat seeder/sample records as real training data.');
})->purpose('Count eligible, independently verified real labels and show review gaps.');

Artisan::command('ai:export-real-training', function (AiTrainingService $trainer) {
    try {
        $result = $trainer->exportVerified();
        $this->info('Exported ' . $result['count'] . ' REAL independently verified labelled records.');
        $this->line('Private dataset path: ' . $result['file']);
        $this->warn('Contains potentially sensitive socioeconomic features: keep private and do not commit to Git.');
        return 0;
    } catch (\Throwable $exception) {
        $this->error($exception->getMessage());
        return 1;
    }
})->purpose('Export verified, deidentified real application features and priority labels as private JSONL.');

Artisan::command('ai:train-priority {--demo : Explicit local-only synthetic training}', function (AiTrainingService $trainer) {
    try {
        $demo = (bool) $this->option('demo');
        $report = $trainer->train($demo);
        $this->info('PHP Decision Tree and Random Forest trained; Python is not required.');
        $this->line('Data source: ' . $report['dataset_source']);
        $this->line('Selected: ' . $report['selected_model_type']);
        $this->line('Version: ' . $report['version']);
        foreach ($report['models'] as $model) {
            $this->line(
                $model['model_type'] . ': accuracy=' . $model['accuracy']
                . ', macro-F1=' . $model['macro_f1']
                . ', validation=' . $model['validation_count']
            );
        }
        $this->warn($demo
            ? 'SYNTHETIC ONLY. Models are inactive until Admin authorizes research use in AI Models. Metrics do not demonstrate real-world validity.'
            : 'Human-approved labels are necessary, but external validation and fairness review are still required before operational use.');
        return 0;
    } catch (\Throwable $exception) {
        $this->error($exception->getMessage());
        return 1;
    }
})->purpose('Train native PHP CART/Random Forest on verified real records or isolated synthetic fixtures.');
