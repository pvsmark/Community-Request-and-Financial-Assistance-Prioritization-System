<?php

return [
    // Opt-in: no ML predictions are generated until a validated model exists.
    'enabled' => (bool) env('AI_ML_ENABLED', false),
    // Only use with generated demo samples in a local/testing environment.
    'demo_mode' => (bool) env('AI_ML_DEMO_MODE', false),
    // Native PHP CART and Random Forest: no Python subprocess.
    'min_training_records' => (int) env('AI_MIN_TRAINING_RECORDS', 20),
];
