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
