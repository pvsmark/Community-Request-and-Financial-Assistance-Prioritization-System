<?php

namespace App\Http\Controllers;

use App\Models\Allotment;
use App\Models\Beneficiary;
use App\Models\BeneficiaryApplication;
use App\Models\Classification;
use App\Models\Department;
use App\Models\Distribution;
use App\Models\MasterList;

class AnalyticsController extends Controller
{
    public function index()
    {
        $totalBudget = (float) Allotment::sum('budget');
        $releasedAssistance = (float) Distribution::where('release_status', 'Released')->sum('released_amount');
        $approvedApplications = BeneficiaryApplication::where('is_synthetic', false)->where('status', 'Approved')->count();
        $totalApplications = BeneficiaryApplication::where('is_synthetic', false)->count();
        $totalBeneficiaries = Beneficiary::count();

        $applicationsByStatus = BeneficiaryApplication::query()
            ->where('is_synthetic', false)
            ->get()
            ->groupBy('status')
            ->map->count();

        $beneficiariesByBarangay = Beneficiary::with('masterList')
            ->get()
            ->groupBy(fn ($beneficiary) => $beneficiary->masterList?->barangay ?? 'Unassigned')
            ->map->count();

        $distributionByStatus = Distribution::query()
            ->get()
            ->groupBy('release_status')
            ->map->count();

        $applicationsByClassification = BeneficiaryApplication::with('classification')
            ->where('is_synthetic', false)
            ->get()
            ->groupBy(fn ($application) => $application->classification?->name ?? 'Unclassified')
            ->map->count();

        $budgetByDepartment = Allotment::with('department')
            ->get()
            ->groupBy(fn ($allotment) => $allotment->department?->name ?? 'Unassigned')
            ->map(fn ($items) => round((float) $items->sum('budget'), 2));

        $applicationsByMonth = BeneficiaryApplication::query()
            ->where('is_synthetic', false)
            ->oldest()
            ->get()
            ->groupBy(fn ($application) => $application->created_at->format('M Y'))
            ->map->count();

        return view('analytics.index', [
            'totalBudget' => $totalBudget,
            'releasedAssistance' => $releasedAssistance,
            'budgetUtilization' => $totalBudget > 0 ? round(($releasedAssistance / $totalBudget) * 100, 1) : 0,
            'totalBeneficiaries' => $totalBeneficiaries,
            'totalProjects' => Allotment::count(),
            'pendingApplications' => BeneficiaryApplication::where('is_synthetic', false)->where('status', 'Pending')->count(),
            'approvedApplications' => $approvedApplications,
            'rejectedApplications' => BeneficiaryApplication::where('is_synthetic', false)->where('status', 'Rejected')->count(),
            'approvalRate' => $totalApplications > 0 ? round(($approvedApplications / $totalApplications) * 100, 1) : 0,
            'pendingReleases' => Distribution::where('release_status', 'Pending')->count(),
            'forVerificationReleases' => Distribution::where('release_status', 'For Verification')->count(),
            'releasedCount' => Distribution::where('release_status', 'Released')->count(),
            'masterListCount' => MasterList::count(),
            'classificationCount' => Classification::count(),
            'departmentCount' => Department::count(),
            'applicationsByStatus' => $applicationsByStatus,
            'beneficiariesByBarangay' => $beneficiariesByBarangay,
            'distributionByStatus' => $distributionByStatus,
            'applicationsByClassification' => $applicationsByClassification,
            'budgetByDepartment' => $budgetByDepartment,
            'applicationsByMonth' => $applicationsByMonth,
        ]);
    }
}
