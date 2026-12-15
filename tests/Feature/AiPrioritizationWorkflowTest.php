<?php

namespace Tests\Feature;

use App\Enums\PriorityLevel;
use App\Models\AiTrainingRecord;
use App\Models\BeneficiaryApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AiPrioritizationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_sqlite_ai_schema_is_available_without_mysql(): void
    {
        $this->assertTrue(Schema::hasTable('ai_models'));
        $this->assertTrue(Schema::hasTable('ai_priority_recommendations'));
        $this->assertTrue(Schema::hasTable('human_review_decisions'));
        $this->assertTrue(Schema::hasTable('ai_training_records'));
        $this->assertSame(['Low', 'Moderate', 'High', 'Very High'], PriorityLevel::values());
    }

    public function test_staff_can_save_a_human_priority_label_without_approving_the_application(): void
    {
        $this->seed();

        $staff = User::where('email', 'staff@example.test')->firstOrFail();
        $application = BeneficiaryApplication::where('status', 'Pending')->firstOrFail();

        $this->actingAs($staff)->post(route('applications.priority-review', $application), [
            'priority_level' => 'High',
            'reason' => 'Confirmed immediate need and high household expenses.',
        ])->assertRedirect(route('applications.show', $application));

        $this->assertDatabaseHas('human_review_decisions', [
            'beneficiary_application_id' => $application->id,
            'reviewed_by' => $staff->id,
            'final_priority_level' => 'High',
        ]);
        $this->assertDatabaseHas('ai_training_records', [
            'beneficiary_application_id' => $application->id,
            'target_priority_level' => 'High',
        ]);
        $this->assertSame('Pending', $application->fresh()->status);
        $features = AiTrainingRecord::firstOrFail()->features;
        $this->assertSame(5, count($features));
        $this->assertArrayNotHasKey('first_name', $features);
        $this->assertArrayNotHasKey('birthdate', $features);
        $this->assertArrayNotHasKey('email', $features);
    }

    public function test_invalid_priority_or_missing_reason_is_rejected(): void
    {
        $this->seed();

        $admin = User::where('email', 'admin@example.test')->firstOrFail();
        $application = BeneficiaryApplication::firstOrFail();

        $this->actingAs($admin)->post(route('applications.priority-review', $application), [
            'priority_level' => 'Critical',
            'reason' => 'Too short',
        ])->assertSessionHasErrors(['priority_level', 'reason']);

        $this->assertDatabaseCount('human_review_decisions', 0);
        $this->assertDatabaseCount('ai_training_records', 0);
    }

    public function test_beneficiary_cannot_assign_human_priority_labels(): void
    {
        $this->seed();
        $beneficiary = User::where('email', 'beneficiary@example.test')->firstOrFail();
        $application = BeneficiaryApplication::firstOrFail();

        $this->actingAs($beneficiary)->post(route('applications.priority-review', $application), [
            'priority_level' => 'High',
            'reason' => 'Attempt to manipulate a priority assessment.',
        ])->assertForbidden();

        $this->assertDatabaseCount('ai_training_records', 0);
    }

    public function test_ml_is_opt_in_and_does_not_generate_fake_predictions(): void
    {
        $this->seed();
        config()->set('ai.enabled', false);

        $admin = User::where('email', 'admin@example.test')->firstOrFail();
        $application = BeneficiaryApplication::firstOrFail();

        $this->actingAs($admin)->post(route('applications.ai-recommend', $application))
            ->assertSessionHas('info');

        $this->assertDatabaseCount('ai_priority_recommendations', 0);
    }

    public function test_training_rejects_unlabelled_seeded_applications(): void
    {
        $this->seed();
        $this->artisan('ai:train-priority')->assertExitCode(1);
        $this->assertDatabaseCount('ai_models', 0);
    }
}
