<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Services\AiTrainingService;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('ai:train-priority {--demo : Train only synthetic demo records (local/testing only)}', function (AiTrainingService $trainer) {
    try {
        $demo = (bool) $this->option('demo');
        $report = $trainer->train($demo);
        $this->info($demo
            ? 'DEMO ONLY: trained Decision Tree and Random Forest from synthetic examples; NOT validated on real applicants.'
            : 'Trained Decision Tree and Random Forest using real human-reviewed labels.');
        $this->line('Selected model: ' . $report['selected_model_type']);
        $this->line('Training run: ' . $report['version']);
        $this->line('Validation metrics: ' . json_encode($report['models']));
        return 0;
    } catch (\Throwable $exception) {
        $this->error($exception->getMessage());
        return 1;
    }
})->purpose('Train priority classifiers from real human-reviewed labels, or explicitly isolated synthetic demo data.');
