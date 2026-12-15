<?php

namespace Tests\Feature;

use App\Models\BeneficiaryApplication;
use App\Models\HumanReviewDecision;
use App\Models\User;
use App\Services\AiTrainingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhpPrioritySupersessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_pending_review_invalidates_an_older_verified_training_label(): void
    {
        $this->seed();
        $staff = User::where('email', 'staff@example.test')->firstOrFail();
        $admin = User::where('email', 'admin@example.test')->firstOrFail();

        $application = BeneficiaryApplication::where('status', 'Pending')->firstOrFail()->replicate();
        $application->email = 'assessment-2026-001@community.org';
        $application->save();

        $this->actingAs($staff)->post(route('applications.priority-review', $application), [
            'priority_level' => 'High',
            'reason' => 'Original human review, subject to independent verification.',
        ])->assertRedirect();

        $first = HumanReviewDecision::where('beneficiary_application_id', $application->id)
            ->latest('id')->firstOrFail();

        $this->actingAs($admin)->post(
            route('applications.priority-review.verify', [$application, $first]),
            [
                'evidence_checked' => 1,
                'verification_note' => 'Original supporting documentation checked independently.',
            ]
        )->assertRedirect();

        $trainer = app(AiTrainingService::class);
        $this->assertCount(1, $trainer->eligibleRecords());

        // A new review must not silently fall back to the older verified label.
        $this->actingAs($staff)->post(route('applications.priority-review', $application), [
            'priority_level' => 'Very High',
            'reason' => 'New case evidence indicates a more urgent priority category.',
        ])->assertRedirect();

        $this->assertCount(0, $trainer->eligibleRecords());
        $latest = HumanReviewDecision::where('beneficiary_application_id', $application->id)
            ->latest('id')->firstOrFail();
        $this->assertSame('Pending', $latest->verification_status);
    }
}
