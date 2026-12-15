@extends('layouts.admin')
@section('title', 'AI Model Governance')
@section('content')
<x-page-header title="AI Model Governance" subtitle="Training readiness, model evaluation, and controlled advisory deployment" />

<style>
    .ai-page{--ai-ink:#102654;--ai-muted:#64748b;--ai-line:#e4eaf4;--ai-soft:#f7f9fd}
    .ai-page .ai-card{background:#fff;border:1px solid var(--ai-line);border-radius:12px;padding:22px;box-shadow:0 10px 30px rgba(15,31,92,.055);margin-bottom:20px;min-width:0}
    .ai-page .ai-overview{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}
    .ai-page .ai-card h2{font-size:18px;line-height:1.35;color:var(--ai-ink);margin:0}
    .ai-page .ai-card h3{font-size:15px;line-height:1.4;color:var(--ai-ink);margin:0}
    .ai-page .ai-subtitle{font-size:13px;line-height:1.65;color:var(--ai-muted);margin:8px 0 0}
    .ai-page .ai-section-head{display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:16px}
    .ai-page .ai-eyebrow{color:var(--ai-muted);font-size:11px;text-transform:uppercase;letter-spacing:.08em;font-weight:700}
    .ai-page .ai-kpi{display:block;font-size:30px;line-height:1.15;font-weight:800;color:var(--ai-ink);margin:7px 0 0}
    .ai-page .ai-levels{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin:16px 0}
    .ai-page .ai-level{border:1px solid var(--ai-line);border-radius:8px;padding:11px 10px;min-width:0;background:var(--ai-soft)}
    .ai-page .ai-level strong{display:block;font-size:19px;color:var(--ai-ink)}
    .ai-page .ai-level span{display:block;font-size:11px;color:var(--ai-muted);margin-top:2px}
    .ai-page .ai-note{font-size:12px;line-height:1.6;color:var(--ai-muted);margin:10px 0 0}
    .ai-page .ai-inline-stat{display:flex;gap:10px;align-items:baseline;flex-wrap:wrap;font-size:13px;color:var(--ai-ink)}
    .ai-page .ai-inline-stat strong{font-size:18px}
    .ai-page .ai-status{display:inline-flex;align-items:center;gap:6px;white-space:nowrap;border-radius:999px;padding:5px 10px;font-size:11px;font-weight:750;background:#f1f5f9;color:#475569}
    .ai-page .ai-status--active{background:#dcfce7;color:#166534}
    .ai-page .ai-status--review{background:#fffbeb;color:#92400e}
    .ai-page .ai-status--info{background:#dbeafe;color:#1d4ed8}
    .ai-page .ai-status--off{background:#edf2f7;color:#526278}
    .ai-page .ai-model-active{border:1px solid #d3ecdf;background:#f1fbf5;padding:14px;border-radius:10px;margin-top:14px}
    .ai-page .ai-model-active strong{display:block;color:#14532d;font-size:15px}
    .ai-page .ai-model-active span{display:block;color:#406454;font-size:12px;line-height:1.6;margin-top:4px}
    .ai-page .ai-command{display:inline-block;font-family:ui-monospace,SFMono-Regular,Consolas,monospace;background:#f1f5fa;border-radius:6px;padding:5px 8px;font-size:11px;margin:4px 5px 0 0;overflow-wrap:anywhere}
    .ai-page .ai-table-scroll{width:100%;overflow-x:auto;overscroll-behavior-x:contain;border:1px solid var(--ai-line);border-radius:10px}
    .ai-page .ai-table{width:100%;min-width:770px;border-collapse:collapse;font-size:13px}
    .ai-page .ai-table th{text-align:left;padding:13px 15px;background:#f7f9fc;color:#617087;font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.035em;border-bottom:1px solid var(--ai-line);white-space:nowrap}
    .ai-page .ai-table td{vertical-align:middle;padding:15px;border-bottom:1px solid #edf1f7;line-height:1.45}
    .ai-page .ai-table tbody tr:last-child td{border-bottom:0}
    .ai-page .ai-table tbody tr:hover td{background:#fafcff}
    .ai-page .ai-model-name{display:block;color:var(--ai-ink);font-size:13px;font-weight:800}
    .ai-page .ai-model-meta{display:block;margin-top:5px;color:var(--ai-muted);font-size:11px;overflow-wrap:anywhere;max-width:250px}
    .ai-page .ai-number{font-size:17px;font-weight:800;color:var(--ai-ink);display:block}
    .ai-page .ai-metric{display:flex;gap:14px;flex-wrap:wrap}
    .ai-page .ai-metric div{min-width:65px}
    .ai-page .ai-metric strong{display:block;color:var(--ai-ink);font-size:14px}
    .ai-page .ai-metric small{color:var(--ai-muted);font-size:11px}
    .ai-page .ai-empty{text-align:center;padding:25px !important;color:var(--ai-muted);line-height:1.7}
    .ai-page .ai-row-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
    .ai-page .ai-btn{display:inline-flex;align-items:center;justify-content:center;min-height:36px;padding:8px 13px;border-radius:8px;border:1px solid #cbd8eb;background:#fff;color:var(--ai-ink);font-size:12px;font-weight:750;cursor:pointer;text-decoration:none;line-height:1.2}
    .ai-page .ai-btn:hover{background:#f1f6ff;border-color:#91b5f7}
    .ai-page .ai-btn:focus-visible,.ai-page .ai-review-panel summary:focus-visible{outline:3px solid #93c5fd;outline-offset:2px}
    .ai-page .ai-btn--primary{background:#102654;color:#fff;border-color:#102654}
    .ai-page .ai-btn--primary:hover{background:#1746a2;color:#fff;border-color:#1746a2}
    .ai-page .ai-btn--quiet{background:#f8fafc}
    .ai-page .ai-reviews{display:grid;gap:10px;margin-top:14px}
    .ai-page .ai-review-panel{border:1px solid var(--ai-line);border-radius:10px;background:#fff;overflow:hidden;scroll-margin-top:20px}
    .ai-page .ai-review-panel summary{cursor:pointer;list-style:none;display:flex;align-items:center;justify-content:space-between;gap:12px;padding:14px 16px;font-weight:750;color:var(--ai-ink);background:#f9fbff}
    .ai-page .ai-review-panel summary::-webkit-details-marker{display:none}
    .ai-page .ai-review-panel summary::after{content:"+";font-size:20px;font-weight:500;color:var(--ai-muted);flex:0 0 auto}
    .ai-page .ai-review-panel[open] summary::after{content:"−"}
    .ai-page .ai-review-inner{padding:18px;border-top:1px solid var(--ai-line)}
    .ai-page .ai-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:15px}
    .ai-page .ai-form-field{display:flex;flex-direction:column;gap:6px;min-width:0}
    .ai-page .ai-form-field>label{font-size:12px;font-weight:750;color:#334155}
    .ai-page .ai-form-field input,.ai-page .ai-form-field select,.ai-page .ai-form-field textarea{width:100%;max-width:100%;border:1px solid #cdd8e9;border-radius:8px;padding:10px 11px;color:var(--ai-ink);background:#fff;font:inherit;font-size:13px;outline:0}
    .ai-page .ai-form-field textarea{min-height:100px;resize:vertical}
    .ai-page .ai-form-field input:focus,.ai-page .ai-form-field select:focus,.ai-page .ai-form-field textarea:focus{border-color:#3b82f6;box-shadow:0 0 0 3px rgba(59,130,246,.12)}
    .ai-page .ai-form-field--wide{grid-column:1 / -1}
    .ai-page .ai-checklist{display:grid;gap:9px;margin:16px 0}
    .ai-page .ai-check{display:flex;align-items:flex-start;gap:12px;border:1px solid var(--ai-line);padding:12px 13px;border-radius:8px;background:#f9fbff;cursor:pointer;font-size:12px;line-height:1.6;color:#334155;font-weight:500}
    .ai-page .ai-check input[type="checkbox"]{width:19px;height:19px;min-width:19px;flex:0 0 19px;margin:1px 0 0;accent-color:#1746a2;cursor:pointer}
    .ai-page .ai-check span{display:block;min-width:0}
    .ai-page .ai-check:has(input:checked){background:#eff6ff;border-color:#93c5fd}
    .ai-page .ai-check:focus-within{outline:2px solid #bfdbfe;outline-offset:2px}
    .ai-page .ai-review-actions{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-top:14px}
    .ai-page .ai-lab-header{display:flex;gap:10px;align-items:center;flex-wrap:wrap}
    .ai-page .ai-lab-top{display:grid;grid-template-columns:minmax(0,1.3fr) minmax(0,1fr);gap:15px;margin:18px 0}
    .ai-page .ai-lab-panel{background:#f8faff;border:1px solid var(--ai-line);border-radius:10px;padding:17px;min-width:0}
    .ai-page .ai-lab-panel h3{margin:0 0 5px}
    .ai-page .ai-lab-panel p{margin:6px 0;font-size:12px;line-height:1.65;color:#526278}
    .ai-page .ai-count{font-size:23px;color:var(--ai-ink);font-weight:800}
    .ai-page .ai-divider{border:0;border-top:1px solid var(--ai-line);margin:21px 0}
    .ai-page .ai-predict{background:#f8faff;border:1px solid #d5e5ff;border-radius:10px;padding:18px;margin-top:20px}
    .ai-page .ai-result{border:1px solid #a9cef7;background:#f0f7ff;border-radius:10px;padding:18px;margin-top:18px}
    .ai-page .ai-result-title{display:flex;align-items:baseline;gap:12px;flex-wrap:wrap;margin:10px 0}
    .ai-page .ai-result-title strong{font-size:22px;color:var(--ai-ink)}
    .ai-page .ai-input-review{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin:14px 0}
    .ai-page .ai-input-review div{border:1px solid #d8e6f5;border-radius:7px;padding:9px 11px;background:#fff}
    .ai-page .ai-input-review span{display:block;color:var(--ai-muted);font-size:11px}
    .ai-page .ai-input-review strong{display:block;font-size:12px;color:var(--ai-ink);margin-top:3px;overflow-wrap:anywhere}
    .ai-page .ai-probability{display:grid;grid-template-columns:85px minmax(0,1fr) 50px;gap:10px;align-items:center;margin:9px 0;font-size:12px}
    .ai-page .ai-bar{height:8px;overflow:hidden;border-radius:999px;background:#dbe7f5}
    .ai-page .ai-bar>span{display:block;height:100%;border-radius:999px;background:#2f73ff}
    .ai-page .ai-caption{font-size:11px;color:var(--ai-muted);line-height:1.6}
    @media(max-width:1060px){
        .ai-page .ai-overview,.ai-page .ai-lab-top{grid-template-columns:1fr}
    }
    @media(max-width:760px){
        .ai-page .ai-card{padding:16px}
        .ai-page .ai-levels{grid-template-columns:repeat(2,minmax(0,1fr))}
        .ai-page .ai-form-grid,.ai-page .ai-input-review{grid-template-columns:1fr}
        .ai-page .ai-probability{grid-template-columns:70px minmax(0,1fr) 46px;gap:6px}
    }
</style>

<div class="ai-page">
    <div class="ai-overview">
        <section class="ai-card" aria-labelledby="ai-verified-heading">
            <div class="ai-section-head">
                <div>
                    <div class="ai-eyebrow">Dataset readiness</div>
                    <h2 id="ai-verified-heading">Verified training records</h2>
                </div>
                <span class="ai-status ai-status--off">Real applications only</span>
            </div>
            <strong class="ai-kpi">{{ number_format($trainingStatus['eligible_verified_real_applications']) }}</strong>
            <p class="ai-subtitle">Independently verified applications eligible for real-data training.</p>
            <div class="ai-levels" aria-label="Verified label distribution">
                @foreach($trainingStatus['by_priority_level'] as $level => $count)
                    <div class="ai-level"><strong>{{ number_format($count) }}</strong><span>{{ $level }}</span></div>
                @endforeach
            </div>
            <div class="ai-inline-stat"><strong>{{ $trainingStatus['pending_verification_reviews'] }}</strong> reviews awaiting independent verification</div>
            <p class="ai-note">Generated research records are not counted as verified applications.</p>
        </section>

        <section class="ai-card" aria-labelledby="ai-deployment-heading">
            <div class="ai-section-head">
                <div>
                    <div class="ai-eyebrow">Production advisory</div>
                    <h2 id="ai-deployment-heading">Model deployment status</h2>
                </div>
                @if($activeModel && config('ai.enabled'))
                    <span class="ai-status ai-status--active">Active</span>
                @elseif($activeModel)
                    <span class="ai-status ai-status--review">Disabled in configuration</span>
                @else
                    <span class="ai-status ai-status--off">Not deployed</span>
                @endif
            </div>
            @if($activeModel && config('ai.enabled'))
                <div class="ai-model-active">
                    <strong>{{ ucwords(str_replace('_', ' ', $activeModel->model_type)) }}</strong>
                    <span>Version {{ $activeModel->version }}</span>
                    <span>Validation accuracy {{ number_format((float) $activeModel->accuracy * 100, 1) }}% · Macro F1 {{ number_format((float) $activeModel->macro_f1, 3) }}</span>
                </div>
                <p class="ai-note">Predictions remain advisory. Approvals, denials and fund allocations are human-controlled.</p>
            @elseif($activeModel)
                <p class="ai-subtitle">A real-data model is authorized but the application-level AI feature is disabled.</p>
                <p class="ai-note">Review <code>AI_ML_ENABLED</code> in the server configuration.</p>
            @else
                <p class="ai-subtitle"><strong>No authorized real-data model is active.</strong></p>
                <p class="ai-note">The existing rule-based assessment remains available. Research models are not used to evaluate actual applicants.</p>
            @endif
            <hr class="ai-divider">
            <div class="ai-eyebrow">Real-model training commands</div>
            <code class="ai-command">php artisan ai:training-status</code>
            <code class="ai-command">php artisan ai:train-priority</code>
        </section>
    </div>

    <section class="ai-card" aria-labelledby="ai-real-models">
        <div class="ai-section-head">
            <div>
                <h2 id="ai-real-models">Real-data models</h2>
                <p class="ai-subtitle">Training creates inactive candidates. An Admin must document independent validation and policy authorization before advisory deployment.</p>
            </div>
            <span class="ai-status ai-status--off">{{ $models->total() }} model(s)</span>
        </div>
        @if($errors->any())
            <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
        @endif
        <div class="ai-table-scroll">
            <table class="ai-table">
                <thead>
                    <tr>
                        <th scope="col">Model / Version</th>
                        <th scope="col">Verified cases</th>
                        <th scope="col">Holdout results</th>
                        <th scope="col">Status</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($models as $model)
                        <tr>
                            <td>
                                <span class="ai-model-name">{{ ucwords(str_replace('_', ' ', $model->model_type)) }}</span>
                                <span class="ai-model-meta">{{ $model->version }}</span>
                                <span class="ai-model-meta">{{ $model->trained_at?->format('M d, Y H:i') }}</span>
                            </td>
                            <td><span class="ai-number">{{ number_format($model->training_count) }}</span><span class="ai-caption">verified cases</span></td>
                            <td>
                                <div class="ai-metric">
                                    <div><strong>{{ number_format((float) $model->accuracy * 100, 1) }}%</strong><small>Accuracy</small></div>
                                    <div><strong>{{ number_format((float) $model->macro_f1, 3) }}</strong><small>Macro F1</small></div>
                                </div>
                                <span class="ai-model-meta">Holdout: {{ $model->validation_count }} cases</span>
                            </td>
                            <td>
                                @if($model->is_active && $model->is_approved)
                                    <span class="ai-status ai-status--active">Active for advisory use</span>
                                @elseif($model->is_approved)
                                    <span class="ai-status ai-status--off">Approved · inactive</span>
                                @else
                                    <span class="ai-status ai-status--review">Awaiting validation</span>
                                @endif
                                @if($model->is_approved)
                                    <span class="ai-model-meta">{{ $model->approver?->name ?? 'Admin' }} · {{ $model->approved_at?->format('M d, Y') }}</span>
                                @endif
                            </td>
                            <td>
                                @if($model->is_active && $model->is_approved)
                                    <form method="POST" action="{{ route('ai.models.deactivate', $model) }}">
                                        @csrf
                                        <button class="ai-btn ai-btn--quiet" type="submit">Pause</button>
                                    </form>
                                @else
                                    <button type="button" class="ai-btn" data-ai-expand="real-review-{{ $model->id }}" aria-controls="real-review-{{ $model->id }}">
                                        Review model
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="ai-empty">
                                No real-data models have been trained yet.<br>
                                Collect independently verified labels, then run the PHP training command.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-pagination :items="$models" />

        @if($models->count())
            <div class="ai-reviews">
                @foreach($models as $model)
                    @unless($model->is_active && $model->is_approved)
                        <details class="ai-review-panel" id="real-review-{{ $model->id }}">
                            <summary>
                                <span>Authorize {{ ucwords(str_replace('_', ' ', $model->model_type)) }} · {{ $model->version }}</span>
                                <span class="ai-status ai-status--review">Requires independent review</span>
                            </summary>
                            <div class="ai-review-inner">
                                <p class="ai-subtitle">Complete these fields only after independently reviewing the real-data validation report and obtaining LGU policy authorization. This form records the authorization; it does not perform scientific validation.</p>
                                <form method="POST" action="{{ route('ai.models.activate', $model) }}">
                                    @csrf
                                    <div class="ai-form-grid">
                                        <div class="ai-form-field">
                                            <label for="validation-{{ $model->id }}">External validation report / reference</label>
                                            <input id="validation-{{ $model->id }}" type="text" name="validation_reference" minlength="10" maxlength="500" required placeholder="Validation report reference">
                                        </div>
                                        <div class="ai-form-field ai-form-field--wide">
                                            <label for="approval-{{ $model->id }}">Evidence-based authorization rationale</label>
                                            <textarea id="approval-{{ $model->id }}" name="approval_note" minlength="50" maxlength="4000" required placeholder="Document review findings and the basis for authorizing advisory use"></textarea>
                                        </div>
                                    </div>
                                    <div class="ai-checklist" role="group" aria-label="Required operational authorization acknowledgements">
                                        <label class="ai-check">
                                            <input type="checkbox" name="external_validation_reviewed" value="1" required>
                                            <span><strong>External validation reviewed.</strong> I have examined the report, error rates and potential subgroup risks.</span>
                                        </label>
                                        <label class="ai-check">
                                            <input type="checkbox" name="lgu_policy_reviewed" value="1" required>
                                            <span><strong>LGU policy approval obtained.</strong> The responsible policy owner has authorized advisory use of this model.</span>
                                        </label>
                                    </div>
                                    <div class="ai-review-actions">
                                        <button type="submit" class="ai-btn ai-btn--primary">Authorize advisory model</button>
                                        <span class="ai-caption">The existing beneficiary approval workflow remains unchanged.</span>
                                    </div>
                                </form>
                            </div>
                        </details>
                    @endunless
                @endforeach
            </div>
        @endif
    </section>

    @if($sandboxAvailable)
        <section class="ai-card" id="research-training-lab" aria-labelledby="ai-research-heading">
            <div class="ai-section-head">
                <div>
                    <div class="ai-lab-header">
                        <h2 id="ai-research-heading">ML Research Lab</h2>
                        <span class="ai-status ai-status--info">Local SQLite only</span>
                    </div>
                    <p class="ai-subtitle">Train and compare PHP classifiers using artificial cases. Research approval does not verify real applicants or authorize real-world decisions.</p>
                </div>
            </div>

            <div class="ai-lab-top">
                <div class="ai-lab-panel">
                    <h3>Training dataset</h3>
                    <span class="ai-count">{{ number_format($trainingStatus['synthetic_demo_training_records']) }}</span>
                    <p>Generated examples on this device. The generator creates 160 labeled cases (40 per priority category) and trains both classifiers without duplicating existing examples.</p>
                    <form method="POST" action="{{ route('ai.research.prepare') }}">
                        @csrf
                        <div class="ai-checklist">
                            <label class="ai-check">
                                <input type="checkbox" name="acknowledge_synthetic" value="1" required>
                                <span>I understand these applications and priority labels are generated by software, not independently verified by LGU staff.</span>
                            </label>
                        </div>
                        <button class="ai-btn ai-btn--primary" type="submit">Generate 160 cases &amp; train models</button>
                    </form>
                </div>

                <div class="ai-lab-panel">
                    <h3>Experiment status</h3>
                    @if($activeSandboxModel)
                        <span class="ai-status ai-status--active" style="margin:10px 0">Research model active</span>
                        <div class="ai-model-name">{{ ucwords(str_replace('_', ' ', $activeSandboxModel->model_type)) }}</div>
                        <span class="ai-model-meta">{{ $activeSandboxModel->version }}</span>
                        <div class="ai-metric" style="margin-top:12px">
                            <div><strong>{{ number_format((float) $activeSandboxModel->accuracy * 100, 1) }}%</strong><small>Artificial holdout accuracy</small></div>
                            <div><strong>{{ number_format((float) $activeSandboxModel->macro_f1, 3) }}</strong><small>Artificial macro F1</small></div>
                        </div>
                    @else
                        <span class="ai-status ai-status--off" style="margin:10px 0">No active research model</span>
                        <p>Train candidates below and authorize one for hypothetical predictions.</p>
                    @endif
                    <p class="ai-caption">These metrics measure generated patterns, not real-world priority accuracy.</p>
                </div>
            </div>

            <div class="ai-section-head">
                <div>
                    <h3>Research model comparison</h3>
                    <p class="ai-subtitle">Select a trained model below to review and authorize research-only predictions.</p>
                </div>
            </div>
            <div class="ai-table-scroll">
                <table class="ai-table">
                    <thead>
                        <tr>
                            <th scope="col">Algorithm / Version</th>
                            <th scope="col">Generated cases</th>
                            <th scope="col">Artificial holdout</th>
                            <th scope="col">Research status</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($sandboxModels as $model)
                            <tr>
                                <td>
                                    <span class="ai-model-name">{{ ucwords(str_replace('_', ' ', $model->model_type)) }}</span>
                                    <span class="ai-model-meta">{{ $model->version }}</span>
                                </td>
                                <td><span class="ai-number">{{ number_format($model->training_count) }}</span><span class="ai-caption">artificial cases</span></td>
                                <td>
                                    <div class="ai-metric">
                                        <div><strong>{{ number_format((float) $model->accuracy * 100, 1) }}%</strong><small>Accuracy</small></div>
                                        <div><strong>{{ number_format((float) $model->macro_f1, 3) }}</strong><small>Macro F1</small></div>
                                    </div>
                                    <span class="ai-model-meta">{{ $model->validation_count }} held-out cases</span>
                                </td>
                                <td>
                                    @if($model->is_active && $model->is_sandbox_approved)
                                        <span class="ai-status ai-status--active">Research active</span>
                                    @elseif($model->is_sandbox_approved)
                                        <span class="ai-status ai-status--off">Previously authorized</span>
                                    @else
                                        <span class="ai-status ai-status--review">Not authorized</span>
                                    @endif
                                    @if($model->sandbox_approved_at)
                                        <span class="ai-model-meta">Admin ID {{ $model->sandbox_approved_by }} · {{ $model->sandbox_approved_at->format('M d, Y') }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if($model->is_active && $model->is_sandbox_approved)
                                        <form method="POST" action="{{ route('ai.research.pause', $model) }}">
                                            @csrf
                                            <button type="submit" class="ai-btn ai-btn--quiet">Pause</button>
                                        </form>
                                    @else
                                        <button type="button" class="ai-btn" data-ai-expand="research-review-{{ $model->id }}" aria-controls="research-review-{{ $model->id }}">
                                            Review &amp; authorize
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="ai-empty">No research models trained yet. Generate the dataset above to begin.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($sandboxModels->count())
                <div class="ai-reviews">
                    @foreach($sandboxModels as $model)
                        @unless($model->is_active && $model->is_sandbox_approved)
                            <details class="ai-review-panel" id="research-review-{{ $model->id }}">
                                <summary>
                                    <span>Research authorization · {{ ucwords(str_replace('_', ' ', $model->model_type)) }} · {{ $model->version }}</span>
                                    <span class="ai-status ai-status--info">Synthetic model</span>
                                </summary>
                                <div class="ai-review-inner">
                                    <p class="ai-subtitle">This authorization allows only predictions on hypothetical household profiles. It is not evidence that generated training cases were verified by real Administrators.</p>
                                    <form method="POST" action="{{ route('ai.research.authorize', $model) }}">
                                        @csrf
                                        <div class="ai-form-grid">
                                            <div class="ai-form-field ai-form-field--wide">
                                                <label for="sandbox-note-{{ $model->id }}">Admin research approval note</label>
                                                <textarea id="sandbox-note-{{ $model->id }}" name="sandbox_approval_note" minlength="30" maxlength="2000" required placeholder="Explain what software behavior and test scenarios are being evaluated"></textarea>
                                            </div>
                                        </div>
                                        <div class="ai-checklist" role="group" aria-label="Research authorization acknowledgements">
                                            <label class="ai-check">
                                                <input type="checkbox" name="acknowledge_generated_labels" value="1" required>
                                                <span><strong>Generated labels acknowledged.</strong> No LGU reviewer has independently verified these synthetic training records.</span>
                                            </label>
                                            <label class="ai-check">
                                                <input type="checkbox" name="acknowledge_research_only" value="1" required>
                                                <span><strong>Research use only.</strong> This model will not be used to prioritize actual applicants or determine financial assistance.</span>
                                            </label>
                                        </div>
                                        <div class="ai-review-actions">
                                            <button type="submit" class="ai-btn ai-btn--primary">Authorize research model</button>
                                            <span class="ai-caption">Only one research model can be active at a time.</span>
                                        </div>
                                    </form>
                                </div>
                            </details>
                        @endunless
                    @endforeach
                </div>
            @endif

            @if($activeSandboxModel)
                <section class="ai-predict" aria-labelledby="ai-predict-heading">
                    <div class="ai-section-head">
                        <div>
                            <h3 id="ai-predict-heading">Run a hypothetical priority prediction</h3>
                            <p class="ai-subtitle">Test an invented household profile. This form is not connected to applicant records, approvals, master lists or fund allocation. Your submitted values remain visible for comparison.</p>
                        </div>
                        <span class="ai-status ai-status--info">Experimental</span>
                    </div>
                    <form method="POST" action="{{ route('ai.research.predict') }}">
                        @csrf
                        <div class="ai-form-grid">
                            <div class="ai-form-field">
                                <label for="lab-income">Monthly income (PHP)</label>
                                <input id="lab-income" type="number" name="monthly_income" min="0" max="5000000" step="0.01" value="{{ old('monthly_income', 4500) }}" required>
                            </div>
                            <div class="ai-form-field">
                                <label for="lab-household">Household size</label>
                                <input id="lab-household" type="number" name="household_size" min="1" max="100" value="{{ old('household_size', 6) }}" required>
                            </div>
                            <div class="ai-form-field">
                                <label for="lab-classification">Classification</label>
                                <select id="lab-classification" name="classification" required>
                                    @foreach(['Low Income', 'PWD', 'Solo Parent', 'Senior Citizen', 'Medical Assistance', 'Educational Assistance', 'Emergency Assistance', 'Unemployed'] as $option)
                                        <option value="{{ $option }}" @selected(old('classification', 'Low Income') === $option)>{{ $option }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="ai-form-field">
                                <label for="lab-employment">Employment status</label>
                                <select id="lab-employment" name="employment_status" required>
                                    @foreach(['Unemployed', 'Self-employed', 'Part-time', 'Employed'] as $option)
                                        <option value="{{ $option }}" @selected(old('employment_status', 'Unemployed') === $option)>{{ $option }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="ai-form-field">
                                <label for="lab-reason">Reason description length (characters)</label>
                                <input id="lab-reason" type="number" name="reason_length" min="0" max="10000" value="{{ old('reason_length', 120) }}" required>
                            </div>
                        </div>
                        <div class="ai-checklist">
                            <label class="ai-check">
                                <input type="checkbox" name="acknowledge_hypothetical" value="1" required>
                                <span>These inputs describe a hypothetical case only. I am not entering a real applicant's information.</span>
                            </label>
                        </div>
                        <button type="submit" class="ai-btn ai-btn--primary">Run Research Prediction</button>
                    </form>
                </section>
            @endif

            @if(session('sandboxPrediction'))
                @php($prediction = session('sandboxPrediction'))
                <section class="ai-result" role="status" aria-live="polite" aria-label="Experimental prediction results">
                    <span class="ai-status ai-status--info">Experimental · Generated training examples</span>
                    <div class="ai-result-title">
                        <span>Predicted priority</span>
                        <strong>{{ $prediction['priority_level'] }}</strong>
                    </div>
                    <p class="ai-subtitle">PHP classifier: <strong>{{ ucwords(str_replace('_', ' ', $prediction['algorithm'])) }}</strong> · Model version: <strong>{{ $prediction['version'] }}</strong> (ID {{ $prediction['model_id'] ?? 'N/A' }})</p>
                    <div class="ai-eyebrow" style="margin-top:16px">Exact inputs used for this prediction</div>
                    <div class="ai-input-review">
                        <div><span>Monthly income</span><strong>PHP {{ number_format((float) ($prediction['submitted_inputs']['monthly_income'] ?? 0), 2) }}</strong></div>
                        <div><span>Household size</span><strong>{{ $prediction['submitted_inputs']['household_size'] ?? 'N/A' }}</strong></div>
                        <div><span>Classification</span><strong>{{ $prediction['submitted_inputs']['classification'] ?? 'N/A' }}</strong></div>
                        <div><span>Employment</span><strong>{{ $prediction['submitted_inputs']['employment_status'] ?? 'N/A' }}</strong></div>
                        <div><span>Reason length</span><strong>{{ $prediction['submitted_inputs']['reason_length'] ?? 'N/A' }} characters</strong></div>
                    </div>
                    <div class="ai-eyebrow">Estimated class probabilities</div>
                    <p class="ai-caption">Uncalibrated estimates from invented labels; not evidence of real-world model reliability.</p>
                    @foreach($prediction['probabilities'] as $priorityLevel => $probability)
                        <div class="ai-probability">
                            <span>{{ $priorityLevel }}</span>
                            <div class="ai-bar"><span style="width:{{ min(100, max(0, $probability * 100)) }}%"></span></div>
                            <strong>{{ number_format($probability * 100, 1) }}%</strong>
                        </div>
                    @endforeach
                    <p class="ai-caption">This experiment did not create or modify any beneficiary application, review, approval, or fund allocation.</p>
                </section>
            @endif
        </section>
    @endif
</div>
@endsection

@section('scripts')
<script>
    document.querySelectorAll('[data-ai-expand]').forEach(function(button) {
        button.addEventListener('click', function() {
            const details = document.getElementById(button.dataset.aiExpand);
            if (!details) return;
            details.open = true;
            details.scrollIntoView({behavior: 'smooth', block: 'start'});
            details.querySelector('summary')?.focus({preventScroll: true});
        });
    });
</script>
@endsection
