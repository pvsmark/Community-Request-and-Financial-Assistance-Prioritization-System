<?php

namespace Tests\Feature;

use App\Models\AiModel;
use App\Models\AiPriorityRecommendation;
use App\Models\AiTrainingRecord;
use App\Models\BeneficiaryApplication;
use App\Models\HumanReviewDecision;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AiSandboxWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_generate_review_and_use_an_experimental_model_without_real_applicant_changes(): void
    {
        $this->seed();

        $admin = User::where('email', 'admin@example.test')->firstOrFail();
        $staff = User::where('email', 'staff@example.test')->firstOrFail();
        $realCount = BeneficiaryApplication::where('is_synthetic', false)->count();
        $files = [];

        try {
            $this->actingAs($staff)->post(route('ai.research.prepare'), [
                'acknowledge_synthetic' => '1',
            ])->assertForbidden();
            $this->assertDatabaseCount('ai_training_records', 0);

            $this->actingAs($admin)->post(route('ai.research.prepare'), [])
                ->assertSessionHasErrors(['acknowledge_synthetic']);
            $this->assertDatabaseCount('ai_training_records', 0);

            $this->actingAs($admin)->post(route('ai.research.prepare'), [
                'acknowledge_synthetic' => '1',
            ])->assertRedirect(route('ai.models.index'));

            $models = AiModel::where('is_demo', true)->get();
            foreach ($models as $model) {
                $files[] = storage_path('app/private/ml/models/' . $model->model_file);
            }

            $this->assertCount(2, $models);
            $this->assertSame(160, AiTrainingRecord::where('is_synthetic', true)->count());
            $this->assertSame(160, HumanReviewDecision::whereNull('reviewed_by')->count());
            $this->assertSame(0, HumanReviewDecision::whereNotNull('reviewed_by')->count());
            $this->assertEquals($realCount, BeneficiaryApplication::where('is_synthetic', false)->count());
            $this->assertSame(0, AiModel::where('is_demo', false)->count());

            foreach ($models as $model) {
                $this->assertFalse($model->is_active);
                $this->assertFalse($model->is_sandbox_approved);
                $this->assertFalse($model->is_approved);
            }

            $payload = [
                'monthly_income' => 4400,
                'household_size' => 6,
                'classification' => 'Low Income',
                'employment_status' => 'Unemployed',
                'reason_length' => 150,
                'acknowledge_hypothetical' => '1',
            ];

            $this->actingAs($admin)->post(route('ai.research.predict'), $payload)
                ->assertSessionHas('info');

            $this->actingAs($staff)->post(route('ai.research.authorize', $models->first()), [
                'acknowledge_generated_labels' => '1',
                'acknowledge_research_only' => '1',
                'sandbox_approval_note' => 'Staff are not permitted to approve generated training models.',
            ])->assertForbidden();

            $model = $models->first();
            $this->actingAs($admin)->post(route('ai.research.authorize', $model), [
                'acknowledge_generated_labels' => 1,
                'acknowledge_research_only' => 1,
                'sandbox_approval_note' => 'Testing trained PHP predictions on completely artificial input fields only.',
            ])->assertRedirect(route('ai.models.index'));

            $this->assertTrue($model->fresh()->is_active);
            $this->assertTrue($model->fresh()->is_sandbox_approved);
            $this->assertFalse($model->fresh()->is_approved);
            $this->assertSame($admin->id, $model->fresh()->sandbox_approved_by);

            $this->actingAs($admin)->get(route('ai.models.index'))
                ->assertOk()
                ->assertSee('ML Research Lab')
                ->assertSee('Run Research Prediction');

            $this->actingAs($admin)->post(route('ai.research.predict'), $payload)
                ->assertRedirect(route('ai.models.index'))
                ->assertSessionHas('_old_input', function ($values) use ($payload): bool {
                    return $values['monthly_income'] == $payload['monthly_income']
                        && $values['household_size'] == $payload['household_size']
                        && $values['reason_length'] == $payload['reason_length']
                        && $values['classification'] === $payload['classification']
                        && $values['employment_status'] === $payload['employment_status'];
                })
                ->assertSessionHas('sandboxPrediction', function ($result) use ($payload, $model): bool {
                    return in_array($result['priority_level'] ?? null,
                        ['Low', 'Moderate', 'High', 'Very High'], true)
                        && ($result['origin'] ?? '') === 'GENERATED SYNTHETIC TRAINING DATA — EXPERIMENTAL'
                        && $result['submitted_inputs']['monthly_income'] == $payload['monthly_income']
                        && $result['submitted_inputs']['household_size'] == $payload['household_size']
                        && $result['submitted_inputs']['classification'] === $payload['classification']
                        && $result['submitted_inputs']['employment_status'] === $payload['employment_status']
                        && $result['submitted_inputs']['reason_length'] == $payload['reason_length']
                        && $result['version'] === $model->version
                        && $result['model_id'] === $model->id;
                });

            // The HTML after redirect must reflect the actual submitted values,
            // not the default PHP 4500/6/120 form values.
            $this->actingAs($admin)->get(route('ai.models.index'))
                ->assertOk()
                ->assertSee('value="4400"', false)
                ->assertSee('value="150"', false)
                ->assertSee('Exact inputs used for this prediction')
                ->assertSee('PHP 4,400.00');

            $this->assertSame(0, AiPriorityRecommendation::count());
            $this->assertSame(0, HumanReviewDecision::whereNotNull('reviewed_by')->count());
            $this->assertSame(0, AiModel::where('is_demo', false)->count());

            $this->actingAs($admin)->post(route('ai.models.activate', $model), [
                'external_validation_reviewed' => 1,
                'lgu_policy_reviewed' => 1,
                'validation_reference' => 'NOT-REAL-LGU-APPROVAL',
                'approval_note' => 'A synthetic model must never be authorized for beneficiary operational decisions.',
            ])->assertNotFound();

            $this->actingAs($admin)->post(route('ai.research.pause', $model))
                ->assertRedirect(route('ai.models.index'));
            $this->assertFalse($model->fresh()->is_active);

            $this->actingAs($admin)->post(route('ai.research.predict'), $payload)
                ->assertSessionHas('info');
            $this->assertSame(0, AiPriorityRecommendation::count());
        } finally {
            foreach ($files as $file) {
                @unlink($file);
            }
        }
    }

    public function test_generated_training_data_cannot_be_misrepresented_as_human_approved(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@example.test')->firstOrFail();
        $this->actingAs($admin)->get(route('applications.index', ['demo' => 1]))
            ->assertOk()
            ->assertDontSee('Synthetic Demo 001');

        $this->actingAs($admin)->get(route('ai.models.index'))
            ->assertOk()
            ->assertSee('generated')
            ->assertDontSee('Authorized for real applicant use');
    }
}
