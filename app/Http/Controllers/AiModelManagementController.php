<?php

namespace App\Http\Controllers;

use App\Models\AiModel;
use App\Models\AuditLog;
use App\Services\AiTrainingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AiModelManagementController extends Controller
{
    public function index(AiTrainingService $trainer)
    {
        return view('ai.models.index', [
            'models' => AiModel::query()
                ->with('approver')
                ->where('is_demo', false)
                ->orderByDesc('trained_at')
                ->paginate(15),
            'trainingStatus' => $trainer->status(),
            'activeModel' => AiModel::query()
                ->where('is_demo', false)
                ->where('is_approved', true)
                ->where('is_active', true)
                ->first(),
            'sandboxAvailable' => app()->environment(['local', 'testing'])
                && DB::connection()->getDriverName() === 'sqlite',
            'sandboxModels' => app()->environment(['local', 'testing'])
                ? AiModel::query()->where('is_demo', true)
                    ->orderByDesc('trained_at')->limit(10)->get()
                : collect(),
            'activeSandboxModel' => app()->environment(['local', 'testing'])
                ? AiModel::query()->where('is_demo', true)
                    ->where('is_sandbox_approved', true)->where('is_active', true)->first()
                : null,
        ]);
    }

    /**
     * Administrator attestation is recorded, not automatically verified:
     * independent external validation and LGU policy approval are prerequisites.
     */
    public function activate(Request $request, AiModel $model): RedirectResponse
    {
        abort_if($model->is_demo, 404);

        $data = $request->validate([
            'external_validation_reviewed' => ['required', 'accepted'],
            'lgu_policy_reviewed' => ['required', 'accepted'],
            'validation_reference' => ['required', 'string', 'min:10', 'max:500'],
            'approval_note' => ['required', 'string', 'min:50', 'max:4000'],
        ]);

        if ($model->training_count < 100 || $model->validation_count < 20
            || $model->accuracy === null || $model->macro_f1 === null) {
            return back()->with('info', 'The model has not met the minimum verified-dataset and validation checks.');
        }

        if (! preg_match('/\A(?:decision_tree|random_forest)_[A-Za-z0-9_]+_real\.json\z/D', $model->model_file)) {
            return back()->with('info', 'Only native PHP models trained on independently verified real data may be activated.');
        }

        $artifact = storage_path('app/private/ml/models/' . $model->model_file);
        if (! is_file($artifact) || ! is_readable($artifact)) {
            return back()->with('info', 'The model file is missing or unreadable.');
        }

        // Confirm the model's serialized type and provenance, without executing code.
        $payload = json_decode((string) file_get_contents($artifact), true);
        if (! is_array($payload)
            || ($payload['format'] ?? null) !== \App\Services\PhpMl\ModelCodec::FORMAT
            || ($payload['demo'] ?? null) !== false
            || ($payload['type'] ?? null) !== $model->model_type) {
            return back()->with('info', 'Model artifact provenance or format could not be verified.');
        }

        DB::transaction(function () use ($request, $model, $data): void {
            $locked = AiModel::whereKey($model->id)->lockForUpdate()->firstOrFail();
            if ($locked->is_demo) {
                throw new RuntimeException('Cannot approve a synthetic model for operational use.');
            }

            AiModel::where('is_demo', false)->where('is_active', true)
                ->update(['is_active' => false]);

            $locked->update([
                'is_approved' => true,
                'is_active' => true,
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
                'approval_note' => $data['approval_note'],
                'validation_reference' => $data['validation_reference'],
            ]);

            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'AI Model Deployment Authorized',
                'description' => "Activated reviewed real-data PHP model {$locked->id} ({$locked->model_type}). "
                    . "Validation reference: {$data['validation_reference']}.",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        return redirect()->route('ai.models.index')
            ->with('success', 'Model activated for advisory use. It does not alter approval or allocation decisions.');
    }

    public function deactivate(Request $request, AiModel $model): RedirectResponse
    {
        abort_if($model->is_demo, 404);
        DB::transaction(function () use ($model, $request): void {
            AiModel::whereKey($model->id)->where('is_demo', false)->update(['is_active' => false]);
            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'AI Model Deployment Paused',
                'description' => "Paused real-data priority model {$model->id}.",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        return redirect()->route('ai.models.index')
            ->with('success', 'AI recommendations paused for this model.');
    }
}
