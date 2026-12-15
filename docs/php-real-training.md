# Native PHP ML: genuine training data collection

## Meaning of a real training example

A real example is an actual beneficiary application reviewed against an LGU-approved
priority rubric, with an explicit human priority label, a written rationale,
and an independent second-person evidence verification. The existing database
contains development sample accounts, not automatically verified training labels.

**No actual verified LGU applicant cases were provided with this repository.**
The project therefore cannot truthfully ship a populated real-world dataset.
Manufacturing applicants, incomes, evidence, or labels would be synthetic data.

## Real-world collection procedure

1. Receive genuine submissions and supporting documents through authorized
   channels, with an appropriate lawful purpose and privacy controls.
2. Admin or Staff opens Applications > View and, using a written LGU-approved
   Low/Moderate/High/Very High rubric, enters the priority category and
   substantive reason under Human Priority Review.
3. A **different** Admin must check case evidence and the rationale and
   choose Verify Label for Real ML Training, supplying an independent note.
4. Only the newest verified review per real application is eligible. A newer
   unverified review makes the older label ineligible for training.
5. Training excludes all synthetic rows, example/test email domains, reviews
   lacking a second verifier, and mismatched stored labels.

## Check and export eligible data

    php artisan migrate
    php artisan ai:training-status
    php artisan ai:export-real-training

The export is saved under storage/app/private/ml/datasets as JSON Lines.
Each line includes only monthly_income, household_size, classification,
employment_status, reason_length, and the verified priority category.
It excludes names, contact details, birthdates, addresses, applicant IDs,
government IDs, supporting documents, and staff identities.

The repo also contains a **header-only** annotation worksheet at
docs/real-priority-label-collection-template.csv. It has no applicant data
and no assumed labels. Never commit a filled worksheet or private export.

## Train PHP models

    php artisan ai:train-priority

The normal command requires at least 100 distinct independently verified
real cases, covering all four priority classes and at least ten independently
verified examples per class. This is a conservative *software minimum*, not
proof of statistically sufficient or unbiased training data. Collect
substantial representative data in **all four** categories and validate
externally before operational use.

Training evaluates both a native PHP Classification Tree (CART/Gini) and
a bootstrap Random Forest using a disjoint stratified ~25% holdout,
measuring accuracy, macro-F1, and per-class recall. Each candidate is
then refitted on all eligible records and saved as a private JSON model.

**Training does not automatically deploy a model.** In the Admin-only
Dashboard -> AI Models page, the reviewing Admin must record a reference to
independent external validation, enter a substantial approval rationale,
and attest that LGU policy owners have approved *advisory* use. The system
checks that the artifact is a compatible, non-synthetic PHP model and
records activation in the audit log. A replacement model stays inactive
until explicitly authorized. Admins may pause active models.

After activation, enable `AI_ML_ENABLED=true` in the server's `.env`
and run `php artisan config:clear`. The normal Applications -> View
screen can then generate advisory classifications. No separate demo
application list or simulated prediction result appears in the staff UI.

This software does **not** itself assess an external report's scientific
validity, fairness, legal adequacy, consent, or stakeholder approval.
Those are real human governance responsibilities, not box-checking.

Models predict advisory categories only. Existing rule-based scoring,
application approvals, and financial allocations do not change.

## Explicitly separate synthetic testing

    php artisan db:seed --class=DemoAiTrainingSeeder
    php artisan ai:train-priority --demo

Alternatively, on **local SQLite** the Admin can use Dashboard -> AI Models ->
ML Research Lab to generate 160 artificial cases and train both classifiers,
review each candidate and explicitly authorize a **research-only** model.
The experimental form accepts made-up household attributes and displays the
result in the research lab; it never writes recommendations to real applications.

An Admin research approval is **not** a genuine label verification, not an LGU
policy approval and not external model validation. Generated records remain
marked synthetic and have no reviewer identity. Research models require their
own signed-off status and cannot be activated via the real-data model approval
route. Demo records and real models are stored separately and cannot cross
over to operational applicants.
Python, scikit-learn, virtual environments, and .joblib artifacts are
not required for native PHP training. Previous Python models must be retrained.

## Governance and validation requirements

- Secure an LGU-approved written priority rubric, a lawful basis for
  processing, data minimization and a retention/deletion plan.
- Audit provenance and reviewer disagreement, including missing evidence.
- Evaluate class imbalance, calibration, subgroup error rates and potential
  disparate impacts before making any operational recommendations.
- Review classification and employment categories as potential sensitive
  attributes or proxies. Keep human oversight and an appeal/override route.
- Validate on a separate representative real-world cohort, not the demo
  seeder, and monitor/rollback models after deployment.

**A passing test suite validates the software, not the social-service
accuracy or fairness of any model.**
