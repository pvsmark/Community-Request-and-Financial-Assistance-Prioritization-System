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


## Synthetic data for local development (not real training data)

The normal training command deliberately rejects automatic demo labels. To test
the complete Python/Laravel flow without real human-labeled applications,
run these commands on the Phase 2 branch in Git Bash:

    php artisan migrate
    php artisan db:seed --class=DemoAiTrainingSeeder
    php artisan ai:train-priority --demo

The seeder is **explicitly invoked only** and restricted to local/testing SQLite.
It creates or refreshes 80 fabricated, clearly marked Pending applications:
20 Very High, 20 High, 20 Moderate, and 20 Low. Their email addresses end in
@example.invalid. The application, training record, and resulting model each
carry machine-readable synthetic/demo provenance flags. Generated labels have
no reviewer ID and are explicitly *not* human-reviewed. Re-running the seeder
does not duplicate the 80 demo applications.

Synthetic training is allowed only with the explicit --demo switch.
Without that switch, ai:train-priority only uses non-synthetic records
with genuine reviewer IDs. Models from these two sources are stored separately
and only the currently selected mode's model is activated.

To test demo predictions after training, edit .env:

    AI_ML_ENABLED=true
    AI_ML_DEMO_MODE=true
    AI_PYTHON_EXECUTABLE=python

Then run php artisan optimize:clear. In the browser choose
Applications -> View synthetic demo applications for ML testing -> View.
Click "Generate Advisory ML Recommendation" on a synthetic application.
The UI clearly marks these results as synthetic and does not allow these
samples to be approved, rejected, or entered into real human review.

To leave demo mode:

    AI_ML_ENABLED=false
    AI_ML_DEMO_MODE=false

Then run php artisan optimize:clear again. Normal applications are the default
list; demo examples appear only through the development-only demo view.

Do not publish synthetic model accuracy as real-world performance. The
artificial cohort has deliberately easy relationships between attributes
and labels. This validates software functionality, **not** eligibility,
fairness, model generalization, or effectiveness for public assistance.
No production operations or actual assistance decisions may use demo models.
