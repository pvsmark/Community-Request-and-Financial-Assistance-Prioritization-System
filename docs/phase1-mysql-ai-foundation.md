# Phase 1: MySQL and AI data foundation

## Included
- Default local MySQL configuration in .env.example; credentials must remain local.
- Four new AI tables with foreign keys, indexes, model metadata, input features and decision history.
- Laravel Eloquent relationships for recommendations and human reviews.
- Four priority categories from the capstone manuscript.
- Initial eligibility policy requiring an explicit human priority label, reviewer, review time, and override explanation when applicable.

## MySQL setup
1. Ensure MySQL 8+ and PHP pdo_mysql are available.
2. Run: CREATE DATABASE community_assistance CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
3. Copy .env.example to .env and set DB credentials.
4. Run php artisan optimize:clear, php artisan migrate, and php artisan test.
5. Only run php artisan db:seed on an appropriate development database.

## Deliberately excluded from Phase 1
- Python Decision Tree / Random Forest training, inference or confidence scores.
- Human-review and override user interface.
- Historical training-data migration and automatic dataset extraction.
- Real MySQL backup/restore implementation.
- SQLite-to-MySQL record transfer.

## Research constraints
The classification labels Low/Moderate/High/Very High come from the paper. Numeric thresholds and policy criteria require stakeholder confirmation. Approval/rejection is not a supervised priority label. Synthetic demonstration data must never be presented as validated LGU review history.

## Validation
Run php artisan test and check migrations on a disposable MySQL instance before merging. Phase 1 avoids edits to existing approval and distribution behavior.
