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

## PHP-native ML with reviewed operational deployment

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
6. Once at least 100 distinct independently verified applications cover all four priority categories with at least ten examples per category,
   run `php artisan ai:train-priority` (no `--demo`).
7. Compare holdout macro-F1, per-class recall, and accuracy. Do not enable
   operational recommendations until LGU policy owners validate rubric
   consistency, subgroup fairness, representativeness and external results.

### Model validation and operational deployment

The training and inference commands use PHP and Laravel Eloquent, with
JSON model files stored in `storage/app/private/ml/models`. Training a model
only creates a **candidate**. A candidate cannot predict for real applicants
until an Admin reviews the independent validation report and LGU policy
authorization, then explicitly activates it from **Dashboard -> AI Models**.
The activation and pause actions are audited, and a newer training run does
not silently replace an approved model.

Set `AI_ML_ENABLED=true` in the server's environment after governance approval
and clear cached configuration with `php artisan config:clear`.
The normal Applications page now contains the advisory AI section; there is
no synthetic-data navigation in the staff workflow. If no reviewed real model
is active, the system continues with its existing rule-based score. No
model prediction approves, rejects, ranks allotment recipients, or transfers funds.

### Admin-controlled machine-learning research lab (local SQLite only)

You can train and **use both PHP classifiers immediately for experimental
predictions without Python and without impersonating actual applicant reviews**:

1. Run `php artisan migrate`, then `php artisan serve` and `npm run dev`.
2. Sign in with the development Admin account and open
   **Dashboard -> AI Models -> ML Research Lab**.
3. Check the generated-data acknowledgement and click
   **Generate 160 Cases and Train PHP Models**. This seeds 40 artificial
   cases per priority level (160 total), then trains Decision Tree and
   Random Forest. A repeat run updates the samples and trains a new version.
4. Compare the holdout metrics, select a trained model, enter an Admin
   research-use approval note and check both research-only acknowledgements.
5. Use the **Run a hypothetical priority prediction** form to enter
   invented income, household size, classification, employment and reason
   length. The page shows the PHP algorithm's prediction and uncalibrated
   class estimates. The Admin can pause the experiment at any time.

The Admin's signoff authorizes **only the artificial-data experiment**, not
an LGU priority assessment. No fabricated Admin, Staff, or LGU verification
records are created. The lab is completely hidden in production environments,
and its results are never attached to real beneficiaries, approvals, master
lists or financial assistance. Existing real application screens are unchanged
until a genuine independently validated real-data model is authorized.

Equivalent local CLI data preparation (still requires Admin approval in the
research lab before use):

    php artisan db:seed --class=DemoAiTrainingSeeder
    php artisan ai:train-priority --demo

The generated examples cannot satisfy the genuine-label requirement.
See `docs/php-real-training.md` for the separate real-data process.

See [Real label collection and audit requirements](docs/php-real-training.md).
