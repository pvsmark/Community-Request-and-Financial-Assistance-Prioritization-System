# Community Request and Financial Assistance Prioritization System

Local Laravel application for managing community assistance requests, beneficiary review, allotments, distributions, analytics, notifications, and beneficiary self-service views.

## Stack

- PHP 8.2+
- Laravel 12
- Composer
- MySQL 8+ for application data (SQLite in-memory for automated tests)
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

The beneficiary suggestion feature is implemented as a **Rule-Based AI**. It uses transparent, predefined decision rules to calculate a beneficiary priority score. It does not use an external AI API, machine learning model, or large language model.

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

- Application details show an `AI-Assisted Priority Score` while staff review the submitted request.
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


## Phase 1: MySQL and AI foundation

This stage prepares four database tables: `ai_models`, `ai_priority_recommendations`, `human_review_decisions`, and `ai_training_records`. No trained machine-learning model or inference is included yet. The existing fixed-rule PHP scoring continues to operate during the transition.

Create the database before migrating:

```sql
CREATE DATABASE community_assistance CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Copy `.env.example` to `.env`, configure `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD`, and ensure PHP's `pdo_mysql` extension is enabled.

```powershell
php artisan optimize:clear
php artisan migrate --seed
php artisan test
```

Do not use `migrate:fresh` on an existing database with important data. SQLite records are not automatically migrated into MySQL. The existing backup controller only supports real SQLite backups and must be updated before using MySQL backups in production.

Priority labels are Low, Moderate, High, Very High. Their numeric score thresholds have not been defined by the capstone paper and must be agreed with LGU staff. Approval status is not automatically a priority label. Training examples should require explicit human-reviewed priority labels; manually seeded sample scores are not validated real-world machine-learning training data.
