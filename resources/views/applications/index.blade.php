@extends('layouts.admin')
@section('title', 'Applications')
@section('content')
<x-page-header title="Beneficiary Applications" subtitle="Review public submissions" />
@if(app()->environment(['local', 'testing']))
    <p class="muted">
        @if(request()->boolean('demo'))
            Viewing synthetic demo records only. <a href="{{ route('applications.index') }}">Return to real applications</a>
        @else
            <a href="{{ route('applications.index', ['demo' => 1]) }}">View synthetic demo applications for ML testing</a>
        @endif
    </p>
@endif
<x-search-filter>
    <x-slot:search>
        <div class="field"><label>Search</label><input name="search" value="{{ request('search') }}" placeholder="Name or barangay"></div>
    </x-slot:search>
    <div class="field"><label>Status</label><select name="status"><option value="">All</option>@foreach(['Pending','Approved','Rejected'] as $status)<option @selected(request('status')===$status)>{{ $status }}</option>@endforeach</select></div>
    <div class="field"><label>Barangay</label><select name="barangay"><option value="">All</option>@foreach($barangays as $barangay)<option @selected(request('barangay')===$barangay)>{{ $barangay }}</option>@endforeach</select></div>
    <div class="field"><label>Classification</label><select name="classification_id"><option value="">All</option>@foreach($classifications as $classification)<option value="{{ $classification->id }}" @selected(request('classification_id')==$classification->id)>{{ $classification->name }}</option>@endforeach</select></div>
</x-search-filter>
<x-data-table>
    <table class="table">
        <thead><tr><th>Name</th><th>Barangay</th><th>Classification</th><th>Status</th><th>Priority Label</th><th>Submitted</th><th></th></tr></thead>
        <tbody>
        @forelse($applications as $application)
            <tr>
                <td>{{ $application->full_name }} @if($application->is_synthetic)<span class="badge badge-pending">SYNTHETIC DEMO</span>@endif</td>
                <td>{{ $application->barangay }}</td>
                <td>{{ $application->classification?->name ?? 'N/A' }}</td>
                <td><x-status-badge :status="$application->status" /></td>
                <td>
                    @if($application->is_synthetic)
                        <span class="muted">Synthetic; excluded</span>
                    @elseif($application->latestPriorityReview)
                        <strong>{{ $application->latestPriorityReview->final_priority_level }}</strong>
                        <span class="muted">({{ $application->latestPriorityReview->verification_status }})</span>
                    @else
                        <span class="muted">Not reviewed</span>
                    @endif
                </td>
                <td>{{ $application->created_at->format('M d, Y') }}</td>
                <td><a class="btn btn-outline" href="{{ route('applications.show', $application) }}">View</a></td>
            </tr>
        @empty
            <tr><td colspan="7">No applications found.</td></tr>
        @endforelse
        </tbody>
    </table>
    <x-pagination :items="$applications" />
</x-data-table>
@endsection
