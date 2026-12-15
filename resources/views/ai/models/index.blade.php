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

@if($sandboxAvailable)
<div class="card" style="margin-top:22px" id="research-training-lab">
    <h3>ML Research Lab</h3>
    <p><strong>Local, Admin-only, synthetic inputs.</strong>
       This is a functional research workspace, not an approval engine.
       Generated labels are <strong>not</strong> human-verified applicant assessments.
       Research authorization does not qualify a model for real-world use.</p>

    <div class="grid grid-2">
        <div>
            <h4>Training dataset</h4>
            <p><strong>{{ number_format($trainingStatus['synthetic_demo_training_records']) }}</strong> generated examples currently available.</p>
            <p>Generate 160 varied artificial applications (40 per priority class), then train native PHP Decision Tree and Random Forest candidates.
               Existing generated records are updated rather than duplicated.</p>
            <form method="POST" action="{{ route('ai.research.prepare') }}">
                @csrf
                <label>
                    <input type="checkbox" name="acknowledge_synthetic" value="1" required>
                    I understand all generated data and priority labels are simulated, not real or independently verified.
                </label>
                <p><button class="btn btn-primary" type="submit">Generate 160 Cases and Train PHP Models</button></p>
            </form>
        </div>
        <div>
            <h4>Experiment status</h4>
            @if($activeSandboxModel)
                <p><strong>Authorized for research:</strong>
                    {{ ucwords(str_replace('_', ' ', $activeSandboxModel->model_type)) }}</p>
                <p>Version: {{ $activeSandboxModel->version }}</p>
                <p>Accuracy on fabricated holdout: {{ number_format((float) $activeSandboxModel->accuracy * 100, 1) }}%</p>
                <p>Macro F1 on fabricated holdout: {{ number_format((float) $activeSandboxModel->macro_f1, 3) }}</p>
                <p class="muted">Metrics measured only on generated examples. They do not validate beneficiary priority decisions.</p>
            @else
                <p>No research model has been activated. Train candidates and authorize one below.</p>
            @endif
        </div>
    </div>

    <h4>Generated-data models and Admin research approval</h4>
    <div style="overflow-x:auto">
        <table class="table">
            <thead>
                <tr>
                    <th>Algorithm</th>
                    <th>Generated cases</th>
                    <th>Holdout evaluation</th>
                    <th>Research authorization</th>
                </tr>
            </thead>
            <tbody>
            @forelse($sandboxModels as $model)
                <tr>
                    <td>
                        <strong>{{ ucwords(str_replace('_', ' ', $model->model_type)) }}</strong>
                        <p class="muted">{{ $model->version }}</p>
                    </td>
                    <td>{{ $model->training_count }} artificial cases</td>
                    <td>
                        Accuracy: {{ number_format((float) $model->accuracy * 100, 1) }}%<br>
                        Macro F1: {{ number_format((float) $model->macro_f1, 3) }}<br>
                        Unseen artificial holdout: {{ $model->validation_count }}
                    </td>
                    <td>
                        @if($model->is_active && $model->is_sandbox_approved)
                            <p><strong>Research approved and active</strong></p>
                            <p class="muted">Authorized by Admin ID {{ $model->sandbox_approved_by }} on
                                {{ $model->sandbox_approved_at?->format('M d, Y H:i') }}</p>
                            <form method="POST" action="{{ route('ai.research.pause', $model) }}">
                                @csrf
                                <button class="btn btn-outline" type="submit">Pause research model</button>
                            </form>
                        @else
                            @if($model->is_sandbox_approved)
                                <p class="muted">Previously authorized for research; now inactive.</p>
                            @else
                                <p class="muted">Not yet approved for research use.</p>
                            @endif
                            <form method="POST" action="{{ route('ai.research.authorize', $model) }}" style="min-width:250px">
                                @csrf
                                <label for="sandbox-note-{{ $model->id }}">Admin research-use approval note</label>
                                <textarea id="sandbox-note-{{ $model->id }}" name="sandbox_approval_note"
                                          rows="3" minlength="30" maxlength="2000" required
                                          placeholder="Explain what software behavior you are testing"></textarea>
                                <label>
                                    <input type="checkbox" name="acknowledge_generated_labels" value="1" required>
                                    I acknowledge these labels were generated by software, not verified by LGU reviewers.
                                </label>
                                <label>
                                    <input type="checkbox" name="acknowledge_research_only" value="1" required>
                                    I authorize only synthetic-input research, not real applicant prioritization.
                                </label>
                                <p><button class="btn btn-outline" type="submit">Authorize research model</button></p>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4">No experimental models trained yet. Generate training cases above.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    @if($activeSandboxModel)
        <div class="note">
            <h4>Run a hypothetical priority prediction</h4>
            <p>Enter a made-up household profile. This form is not connected to applications,
               applicants, beneficiary records, approvals, master lists, or fund allocation.
               Your last submitted values will remain in this form so you can compare experiments.</p>
            <form method="POST" action="{{ route('ai.research.predict') }}">
                @csrf
                <div class="grid grid-2">
                    <div class="field">
                        <label for="lab-income">Monthly income (PHP)</label>
                        <input id="lab-income" type="number" name="monthly_income" min="0" max="5000000"
                               step="0.01" value="{{ old('monthly_income', 4500) }}" required>
                    </div>
                    <div class="field">
                        <label for="lab-household">Household size</label>
                        <input id="lab-household" type="number" name="household_size" min="1" max="100"
                               value="{{ old('household_size', 6) }}" required>
                    </div>
                    <div class="field">
                        <label for="lab-classification">Classification</label>
                        <select id="lab-classification" name="classification" required>
                            @foreach(['Low Income', 'PWD', 'Solo Parent', 'Senior Citizen', 'Medical Assistance', 'Educational Assistance', 'Emergency Assistance', 'Unemployed'] as $option)
                                <option value="{{ $option }}" @selected(old('classification', 'Low Income') === $option)>{{ $option }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="lab-employment">Employment status</label>
                        <select id="lab-employment" name="employment_status" required>
                            @foreach(['Unemployed', 'Self-employed', 'Part-time', 'Employed'] as $option)
                                <option value="{{ $option }}" @selected(old('employment_status', 'Unemployed') === $option)>{{ $option }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="lab-reason">Reason description length (characters)</label>
                        <input id="lab-reason" type="number" name="reason_length" min="0" max="10000"
                               value="{{ old('reason_length', 120) }}" required>
                    </div>
                </div>
                <label>
                    <input type="checkbox" name="acknowledge_hypothetical" value="1" required>
                    These inputs describe a hypothetical case only; I am not entering a real applicant's information.
                </label>
                <p><button type="submit" class="btn btn-primary">Run Research Prediction</button></p>
            </form>
        </div>
    @endif

    @if(session('sandboxPrediction'))
        @php($prediction = session('sandboxPrediction'))
        <div class="alert alert-info">
            <strong>EXPERIMENTAL — TRAINED ONLY ON ARTIFICIAL EXAMPLES</strong>
            <p><strong>Predicted priority:</strong> {{ $prediction['priority_level'] }}</p>
            <p><strong>PHP classifier:</strong> {{ ucwords(str_replace('_', ' ', $prediction['algorithm'])) }}</p>
            <p><strong>Model version:</strong> {{ $prediction['version'] }} (ID {{ $prediction['model_id'] ?? 'N/A' }})</p>
            <p><strong>Exact inputs used for this prediction:</strong></p>
            <ul>
                <li>Monthly income: PHP {{ number_format((float) ($prediction['submitted_inputs']['monthly_income'] ?? 0), 2) }}</li>
                <li>Household size: {{ $prediction['submitted_inputs']['household_size'] ?? 'N/A' }}</li>
                <li>Classification: {{ $prediction['submitted_inputs']['classification'] ?? 'N/A' }}</li>
                <li>Employment status: {{ $prediction['submitted_inputs']['employment_status'] ?? 'N/A' }}</li>
                <li>Reason description length: {{ $prediction['submitted_inputs']['reason_length'] ?? 'N/A' }} characters</li>
            </ul>
            <p class="muted">Uncalibrated class estimates from invented labels (not evidence of real-world suitability):</p>
            @foreach($prediction['probabilities'] as $priorityLevel => $probability)
                <p>{{ $priorityLevel }}: {{ number_format($probability * 100, 1) }}%</p>
            @endforeach
            <p>This did not create or change any beneficiary application, priority review, approval, or allocation.</p>
        </div>
    @endif
</div>
@endif

@endsection
