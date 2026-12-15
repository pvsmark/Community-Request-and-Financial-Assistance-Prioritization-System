<?php

namespace Tests\Feature;

use App\Models\AiModel;
use App\Models\BeneficiaryApplication;
use App\Models\User;
use App\Services\PhpMl\ClassificationTree;
use App\Services\PhpMl\ModelCodec;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AiModelGovernanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_access_governance_and_candidate_models_cannot_predict(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@example.test')->firstOrFail();
        $staff = User::where('email', 'staff@example.test')->firstOrFail();
        $application = BeneficiaryApplication::where('is_synthetic', false)->firstOrFail();

        $candidate = AiModel::create([
            'model_type' => 'decision_tree',
            'version' => 'candidate-review-v1',
            'model_file' => 'decision_tree_candidate_review_real.json',
            'accuracy' => 0.9,
            'macro_f1' => 0.85,
            'training_count' => 100,
            'validation_count' => 25,
            'is_demo' => false,
            // Simulate a stale legacy database flag; approval gate must still block it.
            'is_active' => true,
            'is_approved' => false,
            'trained_at' => now(),
        ]);

        $this->actingAs($staff)->get(route('ai.models.index'))->assertForbidden();
        $this->actingAs($staff)->post(route('ai.models.activate', $candidate))->assertForbidden();
        $this->actingAs($admin)->get(route('ai.models.index'))->assertOk()
            ->assertSee('candidate-review-v1');

        config()->set('ai.enabled', true);
        config()->set('ai.demo_mode', false);

        $this->actingAs($admin)->post(route('applications.ai-recommend', $application))
            ->assertSessionHas('info');
        $this->assertDatabaseCount('ai_priority_recommendations', 0);

        $this->actingAs($admin)->post(route('ai.models.activate', $candidate), [])
            ->assertSessionHasErrors([
                'external_validation_reviewed', 'lgu_policy_reviewed',
                'validation_reference', 'approval_note',
            ]);
        $this->assertFalse($candidate->fresh()->is_approved);
    }

    public function test_admin_can_authorize_and_pause_real_advisory_model_with_documented_review(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@example.test')->firstOrFail();
        $application = BeneficiaryApplication::where('is_synthetic', false)->firstOrFail();

        // Synthetic test fixture validates software controls; not a real-world validation report.
        $tree = new ClassificationTree(maxDepth:3, minLeaf:1);
        $tree->train([
            [1000.0, 7, 'PWD', 'Unemployed', 75],
            [1400.0, 6, 'PWD', 'Unemployed', 65],
            [15000.0, 2, 'Low Income', 'Employed', 40],
            [17500.0, 3, 'Low Income', 'Employed', 45],
        ], ['Very High', 'Very High', 'Low', 'Low']);

        $filename = 'decision_tree_governance_test_real.json';
        $directory = storage_path('app/private/ml/models');
        if (! is_dir($directory)) {
            mkdir($directory, 0700, true);
        }
        $path = $directory . DIRECTORY_SEPARATOR . $filename;
        file_put_contents($path, ModelCodec::encode('decision_tree', $tree->export(), false));

        try {
            $model = AiModel::create([
                'model_type' => 'decision_tree',
                'version' => 'governance-test-v1',
                'model_file' => $filename,
                'accuracy' => 0.94,
                'macro_f1' => 0.90,
                'training_count' => 100,
                'validation_count' => 25,
                'is_demo' => false,
                'is_active' => false,
                'is_approved' => false,
                'trained_at' => now(),
            ]);

            $this->actingAs($admin)->post(route('ai.models.activate', $model), [
                'external_validation_reviewed' => '1',
                'lgu_policy_reviewed' => '1',
                'validation_reference' => 'AUTOMATED-CI-TEST-REFERENCE',
                'approval_note' => 'This is an automated authorization workflow test with a non-operational fixture model.',
            ])->assertRedirect(route('ai.models.index'));

            $model->refresh();
            $this->assertTrue($model->is_active);
            $this->assertTrue($model->is_approved);
            $this->assertSame($admin->id, $model->approved_by);

            config()->set('ai.enabled', true);
            config()->set('ai.demo_mode', false);
            $this->actingAs($admin)->post(route('applications.ai-recommend', $application))
                ->assertSessionHas('success');
            $this->assertDatabaseCount('ai_priority_recommendations', 1);

            $this->actingAs($admin)->post(route('ai.models.deactivate', $model))
                ->assertRedirect(route('ai.models.index'));
            $this->assertFalse($model->fresh()->is_active);

            $this->actingAs($admin)->post(route('applications.ai-recommend', $application))
                ->assertSessionHas('info');
            $this->assertDatabaseCount('ai_priority_recommendations', 1);
        } finally {
            @unlink($path);
        }
    }

    public function test_synthetic_model_cannot_be_authorized_for_normal_review(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@example.test')->firstOrFail();

        $model = AiModel::create([
            'model_type' => 'random_forest',
            'version' => 'synthetic-test-v1',
            'model_file' => 'random_forest_synthetic_test_demo.json',
            'training_count' => 80,
            'validation_count' => 20,
            'is_demo' => true,
            'is_active' => true,
            'is_approved' => false,
            'trained_at' => now(),
        ]);
        $this->actingAs($admin)->post(route('ai.models.activate', $model), [
            'external_validation_reviewed' => '1',
            'lgu_policy_reviewed' => '1',
            'validation_reference' => 'SYNTHETIC-NOT-ELIGIBLE',
            'approval_note' => 'Attempting to authorize a synthetic model in a production workflow test.',
        ])->assertNotFound();
        $this->assertFalse($model->fresh()->is_approved);
    }
}
