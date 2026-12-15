<?php

namespace Tests\Feature;

use App\Models\BeneficiaryApplication;
use App\Models\HumanReviewDecision;
use App\Models\User;
use App\Services\AiTrainingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhpRealTrainingDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_real_label_requires_independent_verification_and_can_be_exported_without_pii(): void
    {
        $this->seed();

        $staff = User::where('email', 'staff@example.test')->firstOrFail();
        $admin = User::where('email', 'admin@example.test')->firstOrFail();
        $application = BeneficiaryApplication::where('status', 'Pending')->firstOrFail()->replicate();
        $application->email = 'case-1001@community.org';
        $application->save();

        $this->actingAs($staff)->post(route('applications.priority-review', $application), [
            'priority_level' => 'High',
            'reason' => 'An authorized staff member documented urgent household needs.',
        ])->assertRedirect(route('applications.show', $application));

        $trainer = app(AiTrainingService::class);
        $this->assertSame(0, $trainer->eligibleRecords()->count());

        $review = HumanReviewDecision::where('beneficiary_application_id', $application->id)->firstOrFail();
        $this->actingAs($admin)->post(
            route('applications.priority-review.verify', [$application, $review]),
            [
                'evidence_checked' => '1',
                'verification_note' => 'Checked original case evidence independently and accepted staff classification.',
            ]
        )->assertRedirect(route('applications.show', $application));

        $this->assertDatabaseHas('human_review_decisions', [
            'id' => $review->id,
            'verification_status' => 'Verified',
            'verified_by' => $admin->id,
        ]);
        $this->assertSame(1, $trainer->eligibleRecords()->count());

        $output = $trainer->exportVerified();
        try {
            $this->assertSame(1, $output['count']);
            $data = file_get_contents($output['file']);
            $this->assertNotFalse($data);
            $this->assertStringContainsString('"label":"High"', $data);
            $this->assertStringNotContainsString('case-1001@community.org', $data);
            $this->assertStringNotContainsString($application->first_name, $data);
            $this->assertStringNotContainsString('reviewed_by', $data);
        } finally {
            @unlink($output['file']);
        }

        // One valid case cannot satisfy the 100-case operational training gate.
        $this->artisan('ai:train-priority')->assertExitCode(1);
    }

    public function test_admin_cannot_independently_verify_own_review(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@example.test')->firstOrFail();
        $application = BeneficiaryApplication::where('status', 'Pending')->firstOrFail()->replicate();
        $application->email = 'case-1002@community.org';
        $application->save();

        $this->actingAs($admin)->post(route('applications.priority-review', $application), [
            'priority_level' => 'Moderate',
            'reason' => 'First-person assessment requires a second reviewer.',
        ])->assertRedirect(route('applications.show', $application));

        $review = HumanReviewDecision::where('beneficiary_application_id', $application->id)->firstOrFail();
        $this->actingAs($admin)->post(
            route('applications.priority-review.verify', [$application, $review]),
            [
                'evidence_checked' => '1',
                'verification_note' => 'Attempting to self-verify this priority label for testing.',
            ]
        )->assertSessionHas('info');

        $this->assertSame(0, app(AiTrainingService::class)->eligibleRecords()->count());
    }

    public function test_seeded_example_applications_cannot_be_verified_as_real_training_cases(): void
    {
        $this->seed();
        $staff = User::where('email', 'staff@example.test')->firstOrFail();
        $admin = User::where('email', 'admin@example.test')->firstOrFail();
        $application = BeneficiaryApplication::where('status', 'Pending')->firstOrFail();

        $this->actingAs($staff)->post(route('applications.priority-review', $application), [
            'priority_level' => 'High',
            'reason' => 'This application came from a demonstration seeder.',
        ])->assertRedirect(route('applications.show', $application));

        $review = HumanReviewDecision::where('beneficiary_application_id', $application->id)->firstOrFail();
        $this->actingAs($admin)->post(
            route('applications.priority-review.verify', [$application, $review]),
            [
                'evidence_checked' => '1',
                'verification_note' => 'A sample seed record is not evidence of a real applicant.',
            ]
        )->assertSessionHas('info');

        $this->assertSame(0, app(AiTrainingService::class)->eligibleRecords()->count());
    }
}
