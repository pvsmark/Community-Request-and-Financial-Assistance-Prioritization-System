# Community Request and Financial Assistance Prioritization System

Local Laravel application for managing community assistance requests, beneficiary review, allotments, distributions, analytics, notifications, and beneficiary self-service views.

## Stack

- PHP 8.2+
- Laravel 12
- Composer
- SQLite for local development
- Vite 7 with the Laravel Vite plugin
- Tailwind CSS 4
- PHPUnit 11

## Official Development Documentation

- [Laravel 12 Documentation](https://laravel.com/docs/12.x)
- [Laravel Installation](https://laravel.com/docs/12.x/installation)
- [Laravel Routing](https://laravel.com/docs/12.x/routing)
- [Laravel Controllers](https://laravel.com/docs/12.x/controllers)
- [Laravel Blade Templates](https://laravel.com/docs/12.x/blade)
- [Laravel Eloquent ORM](https://laravel.com/docs/12.x/eloquent)
- [Laravel Migrations](https://laravel.com/docs/12.x/migrations)
- [Laravel Testing](https://laravel.com/docs/12.x/testing)
- [Laravel Vite Integration](https://laravel.com/docs/12.x/vite)
- [Vite Documentation](https://vite.dev/guide/)
- [Tailwind CSS Documentation](https://tailwindcss.com/docs)
- [Composer Documentation](https://getcomposer.org/doc/)

## Local Setup

Run these commands from this directory:

```powershell
composer install
npm install
Copy-Item .env.example .env
php artisan key:generate
New-Item -ItemType File database\database.sqlite -Force
php artisan migrate --seed
```

The seed data creates local test accounts:

| Role | Email | Password |
| --- | --- | --- |
| Admin | admin@example.test | password |
| Staff | staff@example.test | password |
| Beneficiary | beneficiary@example.test | password |

## Running Locally

Use two terminals during local UI development.

Terminal 1:

```powershell
php artisan serve
```

Terminal 2:

```powershell
npm run dev
```

Open the Laravel URL printed by `php artisan serve`, usually `http://127.0.0.1:8000`. Keep Vite running while editing Blade, CSS, or JavaScript because the layouts load assets through `@vite(['resources/css/app.css', 'resources/js/app.js'])`.

You can also run Laravel's combined development command:

```powershell
composer run dev
```

## Useful Commands

```powershell
php artisan migrate:fresh --seed
php artisan test
npm run build
```

Use `php artisan migrate:fresh --seed` when you want to reset the local dummy data.

## Rule-Based AI Beneficiary Suggestions

The existing beneficiary approval and allotment scoring remains **rule-based**. It uses transparent, predefined decision rules to calculate a beneficiary priority score. Phase 2 adds a separate, optional local trained-model recommendation; the original rule-based score is not automatically replaced.

The Rule-Based AI logic lives in `app/Services/AiPrioritizationService.php` and returns a priority score from 0 to 100.

The score is calculated from the application data:

| Factor | Score |
| --- | ---: |
| Monthly income up to PHP 5,000 | +30 |
| Monthly income PHP 5,001 to PHP 10,000 | +20 |
| Monthly income PHP 10,001 to PHP 15,000 | +10 |
| Household size 6 or more | +20 |
| Household size 4 to 5 | +15 |
| Household size 2 to 3 | +10 |
| Classification is PWD, Senior Citizen, or Solo Parent | +20 |
| Employment status is Unemployed | +15 |
| Reason for assistance is provided | +5 |

The final Rule-Based AI score is capped at 100.

Where the score is used:

- Application details show the existing rule-based priority score while staff review the submitted request.
- When an application is approved, the score is saved to the Master List as both `socio_economic_score` and `ai_priority_score`.
- Allotment details use the saved score to sort approved Master List records as `AI-Assisted Beneficiary Candidates`.
- When staff add selected candidates to an allotment, the score is copied to the beneficiary record as `priority_score`.

This Rule-Based AI recommendation is advisory only. Authorized LGU personnel still make the final approval and beneficiary selection decisions.

## Git Author

This repository is configured to use this local Git author name:

```powershell
git config user.name "Arjun Codilla"
```

Current local email:

```powershell
git config user.email "codillaarjun07@gmail.com"
```

## Application Areas

- Public landing page and application form
- Admin and staff dashboard
- Analytics workspace with charts and KPIs
- Application review and approval
- Master list management
- Allotment and beneficiary management
- Distribution and release tracking
- User, settings, audit log, and backup tools
- Beneficiary dashboard, application status, assistance history, release status, notifications, and profile

## Phase 2: Optional Decision Tree and Random Forest (SQLite)

Phase 2 adds trained priority-category recommendations using local Python/scikit-learn,
while keeping SQLite as the application database. Both algorithms are trained from
human-reviewed labels. Application approval/rejection and seeded rule scores are
**not** automatically treated as machine-learning training targets.

To set up locally (from the Phase 2 feature branch):

1. Install dependencies with `composer install` and `npm install`.
2. In `.env`, use `DB_CONNECTION=sqlite`. Remove any earlier MySQL `DB_DATABASE`
   or `DB_URL` values so Laravel uses `database/database.sqlite`.
3. Create the SQLite database if missing, then run `php artisan migrate`.
4. Install Python 3.10+ and run `python -m pip install -r ml/requirements.txt`.
5. Run `php artisan test` and
   `python -m unittest discover -s ml/tests -v`.
6. Log in as Admin or Staff and record explicit human priority labels with reasons
   on the application details screen.
7. Once at least 20 **different** applications have valid human-reviewed labels
   covering at least two classes, run `php artisan ai:train-priority`.
8. Review holdout accuracy and macro F1, then enable `AI_ML_ENABLED=true` and run
   `php artisan optimize:clear` to permit advisory predictions.

The existing rule-based scores continue to drive approval master-list values and
allotment ordering. The ML classifier predicts a **priority category** and class
probability, not an independently validated numeric benefit-allocation score.
Only staff/admin may label applications or request ML predictions. Results never
automatically approve, deny or allocate assistance.

See [Phase 2 setup, validation and caveats](docs/phase2-sqlite-ml.md) for the
full workflow, Python virtual-environment setup and limitations.


### Local synthetic dataset for Phase 2 testing

To exercise the end-to-end ML flow without using real applicants,
run on a local SQLite database:

    php artisan migrate
    php artisan db:seed --class=DemoAiTrainingSeeder
    php artisan ai:train-priority --demo

This generates 80 **fabricated, clearly marked** applications (20 per priority
level). The demo seeder is restricted to local/testing SQLite, and no generated
label is presented as an actual human review. Real-mode training always excludes
synthetic records.

After local demo training, enable inference in .env using both
AI_ML_ENABLED=true and AI_ML_DEMO_MODE=true, clear configuration with
php artisan optimize:clear, and navigate to Applications -> View synthetic
demo applications for ML testing. Synthetic models can only score synthetic
applications and cannot approve applicants or allocate funds.

The model metrics from this dataset do not establish real-world accuracy.
See docs/phase2-sqlite-ml.md for all operational guardrails.

## PHP-native ML upgrade (stacked feature branch)

Phase 2 now includes native PHP CART Decision Tree and Random Forest classifiers;
Python, scikit-learn, virtual environments, and `.joblib` files are not used by
the new training/inference path. Existing Python model artifacts are not
compatible and must be retrained in PHP.

**Real-world training data cannot be manufactured by a seeder.** A valid real
training label is an explicit, reasoned assessment of a genuine application
that has been independently verified by a different authorized Admin. Existing
`@example.test` records and all synthetic/demo applications are excluded.

### Collect real training data

1. Receive actual beneficiary applications and supporting evidence through
   normal authorized channels, following local privacy and retention rules.
2. Log in as Staff/Admin; on Applications -> View, record a priority category
   and a substantive human rationale under Human Priority Review.
3. Another Admin, not the author of that label, must inspect the real evidence
   and use **Verify Label for Real ML Training** with a separate rationale.
4. The app then marks the priority label Verified. Existing feature snapshots
   are included only after this independent verification.
5. Use `php artisan ai:training-status` to inspect counts, and
   `php artisan ai:export-real-training` to export private deidentified JSONL.
6. Once at least 100 distinct independently verified applications cover at
   least two priority labels with at least four examples in each present
   category, run `php artisan ai:train-priority` (no `--demo`).
7. Compare holdout macro-F1, per-class recall, and accuracy. Do not enable
   operational recommendations until LGU policy owners validate rubric
   consistency, subgroup fairness, representativeness and external results.

### Safe model training and inference

The training and inference commands use the PHP CLI and Laravel Eloquent, with
JSON model files stored in `storage/app/private/ml/models`. The current
rule-based score still controls existing master-list and allotment workflow;
ML predicts *only an advisory category*.

For a *separate*, local-only functionality check, the existing
`DemoAiTrainingSeeder` and `php artisan ai:train-priority --demo` are available.
These are synthetic examples only, never real applicant data, and cannot
satisfy the real-model training gate.

See [Real label collection and audit requirements](docs/php-real-training.md).
