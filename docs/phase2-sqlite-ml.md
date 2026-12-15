# Phase 2: SQLite + human-reviewed machine learning

## Scope

This branch starts directly from main and retains SQLite. It does NOT require the separate
Phase 1 MySQL PR. It adds four SQLite-compatible AI tables, audited human priority labels,
a local Python Decision Tree and Random Forest training command, and an opt-in advisory
prediction action on the existing application detail screen.

The existing rule-based 0-100 score is preserved for approval, master-list ordering, and
beneficiary allotments. The trained models predict a **category**, not a validated numeric
score. Human priority reviews are distinct from approval/rejection decisions.

## Prerequisites and initial setup (Windows Git Bash)

1. Run composer install (creates vendor/autoload.php) and npm install.
2. Copy .env.example to .env only if .env does not exist. Preserve any existing APP_KEY.
3. In .env, set DB_CONNECTION=sqlite. Remove/comment DB_DATABASE and DB_URL values
   from the earlier MySQL setup so Laravel defaults to database/database.sqlite.
4. Ensure database/database.sqlite exists: touch database/database.sqlite.
5. Run php artisan optimize:clear and php artisan migrate.
6. Optionally run php artisan db:seed for local demonstration records.
7. Run php artisan test.

Use php artisan key:generate only when APP_KEY is empty.

Python 3.10+ is required for the ML commands. Activate a local virtual environment
before starting Laravel or running the Artisan training command:

    python -m venv .venv
    source .venv/Scripts/activate
    python -m pip install -r ml/requirements.txt
    python -m unittest discover -s ml/tests -v

If your Windows PHP process cannot find the virtual-environment Python, set
AI_PYTHON_EXECUTABLE to its full python.exe path.

## Label applications

1. Sign in as Staff or Admin.
2. Open Applications -> View.
3. Under Human Priority Review select Low, Moderate, High, or Very High.
4. Enter a substantive reason and save.
5. Repeat for at least 20 **different** applications with at least two priority
   categories and three labelled applications per represented category.

This creates a frozen feature snapshot in ai_training_records. Only the most
recent review per application is used in each training run. Approved/rejected status
and the seeded rule-based scores are NOT ground-truth priority labels.

**Data quality warning:** LGU staff must agree on a consistent label rubric and assess
representativeness before any real use. The built-in seeder is insufficient and must
not be presented as an operational training dataset.

## Train and evaluate

    php artisan ai:train-priority

This trains both real scikit-learn estimators. A stratified 25% holdout is used to
measure accuracy and macro F1, then each deployment model is refitted on all
human-labelled records. The better holdout model is marked active. The other
algorithm and its metrics are retained for comparison.

The holdout metrics from small samples are only preliminary. They are not proof of
fairness, real-world reliability, or eligibility accuracy.

Model artifacts are stored in storage/app/private/ml/models. They are **joblib/pickle**
files: never load files supplied by users or other untrusted sources. Keep them private
and restrict filesystem access.

## Opt in to inference

Only after checking model metrics and label quality, set AI_ML_ENABLED=true in .env:

    php artisan optimize:clear

Open an application and click Generate Advisory ML Recommendation. The output shows
the predicted category, model confidence, algorithm, holdout metrics, and features
used. "Factors used" is NOT a causal explanation. The prediction is stored for audit,
and you can record an independent human priority review.

If Python, a model artifact, or the trained model is unavailable, the app still
shows the existing rule-based score; no fake prediction is generated.

## Out of scope

- Automatic approval, denial, fund allocation, or overwriting existing scoring
- Fairness evaluation, calibration, and full external validation
- Automatic retraining jobs, production monitoring, rollback UI
- Guaranteeing fair or correct prioritization based on simulated data
- Migrating Phase 1 MySQL tables into this separate SQLite branch

Do not merge into production or enable automatic financial decisions without human
validation, bias assessment, clear stakeholder-approved criteria, and audit review.
