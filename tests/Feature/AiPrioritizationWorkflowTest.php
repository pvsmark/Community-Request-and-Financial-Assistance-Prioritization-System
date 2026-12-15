<?php

namespace Tests\Feature;

use App\Enums\PriorityLevel;
use App\Models\AiTrainingRecord;
use App\Models\AiModel;
use App\Models\HumanReviewDecision;
use Database\Seeders\DemoAiTrainingSeeder;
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
        $this->assertTrue(Schema::hasColumn('beneficiary_applications', 'is_synthetic'));
        $this->assertTrue(Schema::hasColumn('ai_training_records', 'is_synthetic'));
        $this->assertTrue(Schema::hasColumn('ai_models', 'is_demo'));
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


    public function test_research_seeder_creates_balanced_160_artificial_examples_and_is_idempotent(): void
    {
        $this->seed(DemoAiTrainingSeeder::class);

        $this->assertDatabaseCount('ai_training_records', 160);
        $this->assertSame(160, BeneficiaryApplication::where('is_synthetic', true)->count());
        $this->assertSame(160, AiTrainingRecord::where('is_synthetic', true)->count());
        $this->assertSame(160, HumanReviewDecision::whereNull('reviewed_by')->count());
        $this->assertDatabaseHas('beneficiary_applications', [
            'email' => 'demo.ai.001@example.invalid',
            'is_synthetic' => true,
            'status' => 'Pending',
        ]);
        foreach (PriorityLevel::values() as $priorityLevel) {
            $this->assertSame(40, AiTrainingRecord::where('target_priority_level', $priorityLevel)->count());
        }

        // A second seed run updates the same demo records instead of duplicating them.
        $this->seed(DemoAiTrainingSeeder::class);
        $this->assertDatabaseCount('ai_training_records', 160);
        $this->assertSame(160, BeneficiaryApplication::where('is_synthetic', true)->count());

        // Production-mode training must not silently accept synthetic labels.
        $this->artisan('ai:train-priority')->assertExitCode(1);
        $this->assertDatabaseCount('ai_models', 0);
    }

    public function test_demo_applications_are_hidden_from_real_list_and_cannot_be_approved(): void
    {
        $this->seed();
        $this->seed(DemoAiTrainingSeeder::class);

        $admin = User::where('email', 'admin@example.test')->firstOrFail();
        $demo = BeneficiaryApplication::where('is_synthetic', true)->firstOrFail();

        $this->actingAs($admin)
            ->get(route('applications.index'))
            ->assertOk()
            ->assertDontSee('Synthetic Demo 001');

        $this->actingAs($admin)
            ->get(route('applications.index', ['demo' => 1]))
            ->assertOk()
            ->assertDontSee('Synthetic Demo 001');

        $this->actingAs($admin)
            ->get(route('applications.show', $demo))
            ->assertNotFound();

        $this->actingAs($admin)
            ->post(route('applications.approve', $demo))
            ->assertSessionHas('info');

        $this->actingAs($admin)
            ->post(route('applications.priority-review', $demo), [
                'priority_level' => 'High',
                'reason' => 'Attempted manual label of a synthetic record.',
            ])
            ->assertSessionHas('info');

        $this->assertSame('Pending', $demo->fresh()->status);
        $this->assertDatabaseMissing('master_lists', ['beneficiary_application_id' => $demo->id]);
        $this->assertDatabaseCount('ai_training_records', 160);
    }

    public function test_demo_model_mode_never_scores_a_real_application(): void
    {
        $this->seed();
        config()->set('ai.enabled', true);
        config()->set('ai.demo_mode', true);

        $admin = User::where('email', 'admin@example.test')->firstOrFail();
        $application = BeneficiaryApplication::where('is_synthetic', false)->firstOrFail();

        $this->actingAs($admin)
            ->post(route('applications.ai-recommend', $application))
            ->assertSessionHas('info');

        $this->assertDatabaseCount('ai_priority_recommendations', 0);
    }

}
