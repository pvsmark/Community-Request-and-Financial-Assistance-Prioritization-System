<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Services\AiTrainingService;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('ai:train-priority', function (AiTrainingService $trainer) {
    try {
        $report = $trainer->train();
        $this->info('Trained Decision Tree and Random Forest using human-reviewed labels.');
        $this->line('Selected model: ' . $report['selected_model_type']);
        $this->line('Training run: ' . $report['version']);
        $this->line('Validation metrics: ' . json_encode($report['models']));
        return 0;
    } catch (\Throwable $exception) {
        $this->error($exception->getMessage());
        return 1;
    }
})->purpose('Train priority classifiers from explicit human-reviewed application labels.');
