<?php

namespace App\Http\Controllers;

use App\Models\AiModel;
use App\Models\AuditLog;
use App\Services\AiTrainingService;
use App\Services\PhpMl\ModelCodec;
use Database\Seeders\DemoAiTrainingSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Isolated, local-only research lab. It never loads beneficiary records,
 * writes applicant recommendations, or attests that generated data is real.
 */
class AiSandboxController extends Controller
{
    private function requireSandboxEnvironment(): void
    {
        abort_unless(app()->environment(['local', 'testing']), 404);
        abort_unless(DB::connection()->getDriverName() === 'sqlite', 404);
    }

    public function prepare(Request $request, AiTrainingService $trainer): RedirectResponse
    {
        $this->requireSandboxEnvironment();

        $request->validate([
            'acknowledge_synthetic' => ['required', 'accepted'],
        ]);

        try {
            // Idempotently generate local-only synthetic records; no reviewer
            // identities or staff approval decisions are manufactured.
            app(DemoAiTrainingSeeder::class)->run();
            $report = $trainer->train(true);
        } catch (Throwable $exception) {
            return back()->with('info', 'Research training could not complete: ' . $exception->getMessage());
        }

        $this->audit($request, 'Research Dataset Generated', 'Generated 160 artificial training examples and trained PHP '
            . 'candidate models; synthetic data is NOT a real-world assessment.');
        return redirect()->route('ai.models.index')->with('success',
            'Created/refreshed 160 synthetic training records and trained both PHP models. '
            . 'Models await your explicit research-use authorization. '
            . 'Best holdout algorithm: ' . $report['selected_model_type'] . '.');
    }

    public function authorize(Request $request, AiModel $model): RedirectResponse
    {
        $this->requireSandboxEnvironment();
        abort_unless($model->is_demo, 404);

        $data = $request->validate([
            'acknowledge_generated_labels' => ['required', 'accepted'],
            'acknowledge_research_only' => ['required', 'accepted'],
            'sandbox_approval_note' => ['required', 'string', 'min:30', 'max:2000'],
        ]);

        if ($model->training_count < 100 || $model->validation_count < 20
            || $model->accuracy === null || $model->macro_f1 === null) {
            return back()->with('info', 'Synthetic model does not have sufficient experimental training data.');
        }

        try {
            $this->predictWithArtifact($model, [
                'monthly_income' => 5200,
                'household_size' => 4,
                'classification' => 'Low Income',
                'employment_status' => 'Part-time',
                'reason_length' => 120,
            ]);
        } catch (Throwable $exception) {
            return back()->with('info', 'The experimental PHP model file is missing or incompatible.');
        }

        DB::transaction(function () use ($request, $model, $data): void {
            $locked = AiModel::whereKey($model->id)->lockForUpdate()->firstOrFail();
            if (! $locked->is_demo) {
                throw new RuntimeException('Non-synthetic models cannot enter the research lab.');
            }
            AiModel::where('is_demo', true)->where('is_active', true)->update(['is_active' => false]);
            $locked->update([
                'is_active' => true,
                'is_approved' => false, // Never confuse research use with real-world approval.
                'is_sandbox_approved' => true,
                'sandbox_approved_by' => $request->user()->id,
                'sandbox_approved_at' => now(),
                'sandbox_approval_note' => $data['sandbox_approval_note'],
            ]);
            $this->audit($request, 'Synthetic Model Authorized for Research',
                "Admin authorized synthetic-only research model {$locked->id} "
                . "({$locked->model_type}), without approving any real beneficiary labels.");
        });

        return redirect()->route('ai.models.index')->with('success',
            'Experimental model authorized for synthetic input testing only. No actual applicant was evaluated.');
    }

    public function pause(Request $request, AiModel $model): RedirectResponse
    {
        $this->requireSandboxEnvironment();
        abort_unless($model->is_demo, 404);

        DB::transaction(function () use ($request, $model): void {
            AiModel::whereKey($model->id)->where('is_demo', true)
                ->update(['is_active' => false]);
            $this->audit($request, 'Synthetic Research Model Paused',
                "Admin paused synthetic-only research model {$model->id}.");
        });

        return redirect()->route('ai.models.index')
            ->with('success', 'Experimental model paused.');
    }

    public function predict(Request $request): RedirectResponse
    {
        $this->requireSandboxEnvironment();
        $data = $request->validate([
            'monthly_income' => ['required', 'numeric', 'min:0', 'max:5000000'],
            'household_size' => ['required', 'integer', 'min:1', 'max:100'],
            'classification' => ['required', 'string', 'min:2', 'max:255'],
            'employment_status' => ['required', 'string', 'min:2', 'max:255'],
            'reason_length' => ['required', 'integer', 'min:0', 'max:10000'],
            'acknowledge_hypothetical' => ['required', 'accepted'],
        ]);

        $model = AiModel::query()
            ->where('is_demo', true)
            ->where('is_active', true)
            ->where('is_sandbox_approved', true)
            ->latest('trained_at')
            ->first();

        if (! $model) {
            return back()->with('info', 'An Admin must authorize a generated research model first.');
        }

        try {
            $result = $this->predictWithArtifact($model, $data);
        } catch (Throwable $exception) {
            return back()->with('info', 'Could not run the research prediction using the saved PHP model.');
        }

        // Persist the exact inputs alongside the result: without this, the
        // redirect resets the form to defaults and makes two predictions with
        // different inputs appear inconsistent.
        $submittedInputs = [
            'monthly_income' => $data['monthly_income'],
            'household_size' => $data['household_size'],
            'classification' => $data['classification'],
            'employment_status' => $data['employment_status'],
            'reason_length' => $data['reason_length'],
        ];

        // Prediction belongs solely to the temporary lab screen. No beneficiary
        // application, review, recommendation, audit prediction or allocation is created.
        return redirect()->route('ai.models.index')->with('sandboxPrediction', [
            'priority_level' => $result['priority_level'],
            'probabilities' => $result['class_probabilities'],
            'algorithm' => $model->model_type,
            'version' => $model->version,
            'model_id' => $model->id,
            'submitted_inputs' => $submittedInputs,
            'origin' => 'GENERATED SYNTHETIC TRAINING DATA — EXPERIMENTAL',
        ])->withInput($submittedInputs);
    }

    private function predictWithArtifact(AiModel $model, array $features): array
    {
        if (! $model->is_demo
            || ! preg_match('/\A(?:decision_tree|random_forest)_[A-Za-z0-9_]+_demo\.json\z/D', $model->model_file)) {
            throw new RuntimeException('This is not an isolated synthetic model artifact.');
        }

        $file = storage_path('app/private/ml/models/' . $model->model_file);
        if (! is_file($file) || ! is_readable($file) || filesize($file) > 100_000_000) {
            throw new RuntimeException('Research model file is unavailable.');
        }

        $json = file_get_contents($file);
        if ($json === false) {
            throw new RuntimeException('Could not read research model file.');
        }

        return ModelCodec::predict($json, $model->model_type, true, $features);
    }

    private function audit(Request $request, string $action, string $description): void
    {
        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => $action,
            'description' => $description,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);
    }
}
