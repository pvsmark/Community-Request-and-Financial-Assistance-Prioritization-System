@extends('layouts.admin')
@section('title', 'AI Model Governance')
@section('content')
<x-page-header title="AI Model Governance" subtitle="Verified training data, model validation and advisory deployment" />

<div class="grid grid-2">
    <div class="card">
        <h3>Verified Training Records</h3>
        <p><strong>{{ number_format($trainingStatus['eligible_verified_real_applications']) }}</strong> independently verified applications</p>
        @foreach($trainingStatus['by_priority_level'] as $level => $count)
            <p>{{ $level }}: {{ number_format($count) }}</p>
        @endforeach
        <p><strong>Awaiting independent review:</strong> {{ $trainingStatus['pending_verification_reviews'] }}</p>
        <p class="muted">Only actual applications with a reviewed and independently verified label can enter real training. No synthetic data is used.</p>
    </div>
    <div class="card">
        <h3>Advisory Model Status</h3>
        @if($activeModel && config('ai.enabled'))
            <p><strong>Active:</strong> {{ ucwords(str_replace('_', ' ', $activeModel->model_type)) }} — v{{ $activeModel->version }}</p>
            <p><strong>Validation accuracy:</strong> {{ number_format((float) $activeModel->accuracy * 100, 1) }}%</p>
            <p><strong>Macro F1:</strong> {{ number_format((float) $activeModel->macro_f1, 3) }}</p>
            <p class="muted">Only advisory classification. All approvals, denials, and fund allocations remain human-controlled.</p>
        @elseif($activeModel)
            <p>Model approved, but the application-wide AI feature is disabled.</p>
            <p class="muted">Review AI_ML_ENABLED in the local environment.</p>
        @else
            <p><strong>No authorized model is active.</strong></p>
            <p class="muted">Existing rule-based assessment continues as usual. No simulated scores are shown for real applicants.</p>
        @endif
        <p>After collecting genuine verified cases, train candidate models offline:</p>
        <p><code>php artisan ai:training-status</code></p>
        <p><code>php artisan ai:train-priority</code></p>
    </div>
</div>

<div class="card">
    <h3>Trained Models and Deployment Review</h3>
    <p class="muted">Training creates candidates, not automatic production deployments. Before activating a model, independently assess representativeness, error rates, fairness, the LGU policy rubric and external validation. Recording a reference below is an attestation, not automatic validation by the application.</p>
    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif
    <div style="overflow-x:auto">
        <table class="table">
            <thead>
                <tr>
                    <th>Model / Version</th>
                    <th>Verified cases</th>
                    <th>Holdout</th>
                    <th>Review</th>
                    <th>Deployment</th>
                </tr>
            </thead>
            <tbody>
                @forelse($models as $model)
                    <tr>
                        <td>
                            <strong>{{ ucwords(str_replace('_', ' ', $model->model_type)) }}</strong>
                            <div class="muted">{{ $model->version }}</div>
                            <small>{{ $model->trained_at?->format('M d, Y H:i') }}</small>
                        </td>
                        <td>{{ $model->training_count }}</td>
                        <td>
                            Accuracy: {{ number_format((float) $model->accuracy * 100, 1) }}%<br>
                            Macro F1: {{ number_format((float) $model->macro_f1, 3) }}<br>
                            Validated: {{ $model->validation_count }}
                        </td>
                        <td>
                            @if($model->is_approved)
                                <strong>Reviewed</strong><br>
                                <small>{{ $model->approver?->name ?? 'Admin' }} — {{ $model->approved_at?->format('M d, Y') }}</small>
                                <p class="muted">{{ $model->validation_reference }}</p>
                            @else
                                <strong>Awaiting validation</strong>
                            @endif
                        </td>
                        <td>
                            @if($model->is_active)
                                <strong>Active for advisory use</strong>
                                <form method="POST" action="{{ route('ai.models.deactivate', $model) }}" style="margin-top:8px">
                                    @csrf
                                    <button type="submit" class="btn btn-outline">Pause recommendations</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('ai.models.activate', $model) }}" style="min-width:260px">
                                    @csrf
                                    <label for="validation-{{ $model->id }}">External validation report / reference</label>
                                    <input id="validation-{{ $model->id }}" type="text" name="validation_reference"
                                           minlength="10" maxlength="500" required placeholder="Reference to completed validation">
                                    <label for="approval-{{ $model->id }}">Evidence-based authorization rationale</label>
                                    <textarea id="approval-{{ $model->id }}" name="approval_note"
                                              rows="3" minlength="50" maxlength="4000" required></textarea>
                                    <label><input type="checkbox" name="external_validation_reviewed" value="1" required>
                                        External validation and subgroup risks reviewed</label>
                                    <label><input type="checkbox" name="lgu_policy_reviewed" value="1" required>
                                        LGU policy owner approved advisory deployment</label>
                                    <button type="submit" class="btn btn-outline">Authorize advisory model</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5">No real-data PHP models trained. Gather verified labels and use the Artisan training command.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-pagination :items="$models" />
</div>
@endsection
