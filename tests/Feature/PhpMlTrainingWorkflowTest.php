<?php

namespace Tests\Feature;

use App\Models\AiModel;
use App\Models\BeneficiaryApplication;
use App\Models\User;
use App\Services\AiFeatureExtractor;
use App\Services\AiModelInferenceService;
use App\Services\AiTrainingService;
use Database\Seeders\DemoAiTrainingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhpMlTrainingWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_php_decision_tree_and_forest_train_and_infer_only_in_demo_mode(): void
    {
        $this->seed();
        $this->seed(DemoAiTrainingSeeder::class);
        $files = [];

        try {
            $report = app(AiTrainingService::class)->train(true);
            $this->assertSame('synthetic_test_only', $report['dataset_source']);
            $this->assertCount(2, $report['models']);
            $this->assertEqualsCanonicalizing(
                ['decision_tree', 'random_forest'],
                array_column($report['models'], 'model_type')
            );
            $this->assertDatabaseCount('ai_models', 2);
            foreach (AiModel::all() as $model) {
                $this->assertTrue($model->is_demo);
                $this->assertFalse($model->is_active, 'Training must not auto-activate models.');
                $this->assertFalse($model->is_sandbox_approved);
                $this->assertStringEndsWith('.json', $model->model_file);
                $file = storage_path('app/private/ml/models/' . $model->model_file);
                $files[] = $file;
                $this->assertFileExists($file);
            }

            config()->set('ai.enabled', true);
            config()->set('ai.demo_mode', true);
            $application = BeneficiaryApplication::where('is_synthetic', true)->firstOrFail();

            try {
                app(AiModelInferenceService::class)->recommend(
                    $application,
                    app(AiFeatureExtractor::class)
                );
                $this->fail('An unapproved synthetic model cannot serve predictions.');
            } catch (\RuntimeException $exception) {
                $this->assertStringContainsString('Train a PHP demo model', $exception->getMessage());
            }

            $admin = User::where('email', 'admin@example.test')->firstOrFail();
            $modelToAuthorize = AiModel::where('is_demo', true)->firstOrFail();
            $this->actingAs($admin)->post(route('ai.research.authorize', $modelToAuthorize), [
                'acknowledge_generated_labels' => 1,
                'acknowledge_research_only' => 1,
                'sandbox_approval_note' => 'Admin explicitly authorizes only software research using artificial training records.',
            ])->assertRedirect(route('ai.models.index'));

            $this->assertTrue($modelToAuthorize->fresh()->is_active);
            $this->assertTrue($modelToAuthorize->fresh()->is_sandbox_approved);
            $this->assertFalse($modelToAuthorize->fresh()->is_approved);

            $prediction = app(AiModelInferenceService::class)->recommend(
                $application,
                app(AiFeatureExtractor::class)
            );

            $this->assertTrue($prediction->model->is_demo);
            $this->assertContains($prediction->predicted_priority_level, [
                'Low', 'Moderate', 'High', 'Very High',
            ]);
            $this->assertGreaterThanOrEqual(0, (float) $prediction->confidence);
            $this->assertLessThanOrEqual(1, (float) $prediction->confidence);
            $this->assertSame(5, count($prediction->factors_used));

            config()->set('ai.demo_mode', false);
            $this->assertSame(0, app(AiTrainingService::class)->eligibleRecords()->count());
        } finally {
            foreach ($files as $file) {
                @unlink($file);
            }
        }
    }
}
