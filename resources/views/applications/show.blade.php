@extends('layouts.admin')
@section('title', 'Application Details')
@section('content')
<x-page-header title="Application Details" subtitle="Review applicant information and advisory priority score" />
<div class="grid grid-2">
    <div class="card">
        <h3>Applicant Information</h3>
        <p><strong>Name:</strong> {{ $application->full_name }}</p>
        <p><strong>Gender:</strong> {{ $application->gender }}</p>
        <p><strong>Birthdate:</strong> {{ $application->birthdate->format('M d, Y') }}</p>
        <p><strong>Contact:</strong> {{ $application->contact_number }}</p>
        <p><strong>Email:</strong> {{ $application->email ?? 'N/A' }}</p>
        <p><strong>Address:</strong> {{ $application->address }}, {{ $application->barangay }}</p>
        <p><strong>Status:</strong> <x-status-badge :status="$application->status" /></p>
        @if($application->supporting_document)
            <p><a class="btn btn-outline" href="{{ route('applications.document', $application) }}">Download Supporting Document</a></p>
        @endif
    </div>
    <div class="card">
        <h3>Socio-economic Information</h3>
        <p><strong>Classification:</strong> {{ $application->classification?->name ?? 'N/A' }}</p>
        <p><strong>Monthly Income:</strong> PHP {{ number_format($application->monthly_income, 2) }}</p>
        <p><strong>Household Size:</strong> {{ $application->household_size }}</p>
        <p><strong>Employment:</strong> {{ $application->employment_status ?? 'N/A' }}</p>
        <p><strong>Civil Status:</strong> {{ $application->civil_status ?? 'N/A' }}</p>
        <div class="note"><strong>Existing rule-based priority score:</strong> {{ $score }}/100<br>This is a fixed scoring rule, not a trained machine-learning prediction. Final approval remains with authorized LGU personnel.</div>
    </div>
</div>
<div class="card">
    <h3>Decision Tree / Random Forest Recommendation</h3>
    <p class="muted">Advisory machine learning only. No prediction changes an application's approval status or existing rule-based score.</p>
    @if($mlRecommendation)
        <p><strong>Predicted priority level:</strong> {{ $mlRecommendation->predicted_priority_level }}</p>
        <p><strong>Model confidence:</strong> {{ number_format((float) $mlRecommendation->confidence * 100, 1) }}% (model probability, not a guarantee)</p>
        <p><strong>Algorithm:</strong> {{ str_replace('_', ' ', ucwords($mlRecommendation->model?->model_type ?? 'Unknown', '_')) }}</p>
        <p><strong>Holdout accuracy:</strong> {{ number_format((float) $mlRecommendation->model?->accuracy * 100, 1) }}%
        | <strong>Macro F1:</strong> {{ number_format((float) $mlRecommendation->model?->macro_f1, 3) }}</p>
        <p><strong>Model inputs:</strong> {{ implode(', ', $mlRecommendation->factors_used ?? []) }} (not causal explanations)</p>
        <p class="muted">Generated {{ $mlRecommendation->generated_at->format('M d, Y H:i') }}. Predictions are not automatically refreshed if application details change.</p>
    @else
        <p class="muted">No trained-model recommendation has been generated for this application.</p>
    @endif
    @if(config('ai.enabled'))
        <form method="POST" action="{{ route('applications.ai-recommend', $application) }}">
            @csrf
            <button type="submit" class="btn btn-outline">Generate Advisory ML Recommendation</button>
        </form>
    @else
        <p class="muted">ML inference is disabled. Label applications, train and validate models, then set AI_ML_ENABLED=true.</p>
    @endif
</div>
<div class="card">
    <h3>Human Priority Review</h3>
    <p class="muted">Staff or Admin may assign an explicit priority label. This is separate from approving or rejecting assistance.</p>
    @if($latestPriorityReview)
        <p><strong>Latest human priority:</strong> {{ $latestPriorityReview->final_priority_level }}</p>
        <p><strong>Reviewed by:</strong> {{ $latestPriorityReview->reviewer?->name ?? 'Former staff member' }} on {{ $latestPriorityReview->reviewed_at->format('M d, Y H:i') }}</p>
        <p><strong>Reason:</strong> {{ $latestPriorityReview->reason }}</p>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif
    <form method="POST" action="{{ route('applications.priority-review', $application) }}">
        @csrf
        <div class="field">
            <label for="priority_level">Human-reviewed priority level</label>
            <select id="priority_level" name="priority_level" required>
                <option value="">Select a priority level</option>
                @foreach(\App\Enums\PriorityLevel::values() as $level)
                    <option value="{{ $level }}" @selected(old('priority_level', $latestPriorityReview?->final_priority_level) === $level)>{{ $level }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="priority_reason">Rationale for the assigned priority</label>
            <textarea id="priority_reason" name="reason" rows="3" minlength="10" maxlength="2000" required>{{ old('reason') }}</textarea>
        </div>
        <button type="submit" class="btn btn-primary">Save Human Priority Review</button>
    </form>
    <p class="muted">Only reviewed and explicitly labelled applications can enter the future training dataset. Labels should follow an agreed LGU rubric.</p>
</div>
<div class="card">
    <h3>Reason for Assistance</h3>
    <p>{{ $application->reason_for_assistance }}</p>
    @if($application->remarks)<p><strong>Review Remarks:</strong> {{ $application->remarks }}</p>@endif
</div>
@if($application->status === 'Pending')
<div class="grid grid-2">
    <form class="card" method="POST" action="{{ route('applications.approve', $application) }}">
        @csrf
        <h3>Approve Application</h3>
        <x-form-textarea label="Remarks" name="remarks" />
        <button class="btn btn-accent">Approve and Create Beneficiary Account</button>
    </form>
    <form class="card" method="POST" action="{{ route('applications.reject', $application) }}">
        @csrf
        <h3>Reject Application</h3>
        <x-form-textarea label="Remarks" name="remarks" required />
        <button class="btn btn-danger">Reject Application</button>
    </form>
</div>
@endif
@endsection
