<?php

return [
    // Opt-in: no ML predictions are generated until a validated model exists.
    'enabled' => (bool) env('AI_ML_ENABLED', false),
    // Only use with generated demo samples in a local/testing environment.
    'demo_mode' => (bool) env('AI_ML_DEMO_MODE', false),
    'python' => env('AI_PYTHON_EXECUTABLE', PHP_OS_FAMILY === 'Windows' ? 'python' : 'python3'),
    'min_training_records' => (int) env('AI_MIN_TRAINING_RECORDS', 20),
];
