# Phase 2: SQLite and PHP-native machine learning

Laravel and SQLite remain the application stack. The updated PHP-only
feature branch adds CART Decision Tree and Random Forest classifiers.
Training and prediction now run inside PHP, with JSON model artifacts,
and no Python process or external Composer ML dependency.

Commands:

    composer install
    php artisan migrate
    php artisan test
    php artisan ai:training-status
    php artisan ai:export-real-training
    php artisan ai:train-priority

Only verified, non-synthetic, real applicant labels enter operational
training. Sample accounts and generated demo data are not real labels.
At least 100 distinct independently verified cases are required by the
default real-data training gate, spanning all four priority levels with
at least ten cases per level. This is a minimum software gate, not
proof of statistical adequacy; collect a representative sample.

See [real label collection, verification and governance](php-real-training.md).

Local-only functionality testing may still use:

    php artisan db:seed --class=DemoAiTrainingSeeder
    php artisan ai:train-priority --demo

These artificial records have no real-world validity. Prediction mode
is controlled by AI_ML_ENABLED and AI_ML_DEMO_MODE, both false by default.


## Normal application and deployment workflow

In the native PHP branch, synthetic records are not displayed in the
Applications page, including when the request contains a demo query
parameter. The ordinary application review page shows the advisory AI
panel only when a genuine independently validated model has been
explicitly approved and activated by an Admin.

A real training run produces **candidate** models only. The Admin-only
AI Models page displays verification counts and holdout metrics, and
records documented validation/policy signoff before activating a model.
Activation and pausing are audited. A new candidate does not automatically
replace an approved model. The AI_ML_ENABLED flag must also be true.

The generated synthetic dataset remains available for unit/integration
testing with the --demo command. It never becomes a production dataset
and cannot justify operational predictions for genuine applicants.

## Admin research lab — immediately usable PHP classifiers

For local SQLite development, run `php artisan migrate`, sign in as the
development Admin, and open Dashboard -> AI Models -> ML Research Lab.

After acknowledging that the dataset is invented, click
**Generate 160 Cases and Train PHP Models**. It generates 40 artificial
examples per priority class and trains PHP Decision Tree and Random Forest.

The Admin selects a trained candidate, explicitly authorizes its
**research-only** use, and enters a made-up household profile into the
research prediction form. Model probabilities are uncalibrated and derived
only from invented patterns, so this verifies functionality rather than
real-world accuracy. No beneficiary application is scored or changed.

In production environments the research-lab routes are unavailable. Real
application recommendations still require validated human-reviewed data
and separately approved real-world model deployment.
