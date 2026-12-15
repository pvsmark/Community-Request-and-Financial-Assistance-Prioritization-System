<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\AiModel;
use App\Models\BeneficiaryApplication;
use App\Models\Classification;
use App\Models\MasterList;
use App\Models\Notification as UserNotification;
use App\Models\Role;
use App\Models\User;
use App\Services\AiPrioritizationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminApplicationController extends Controller
{
    public function index(Request $request)
    {
        // Only genuine applications appear in normal operations; query parameters cannot reveal demo fixtures.
        $query = BeneficiaryApplication::with('classification', 'reviewer', 'latestPriorityReview')
            ->where('is_synthetic', false);

        $query->when($request->search, function ($q, $search) {
            $q->where(function ($nested) use ($search) {
                $nested->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('barangay', 'like', "%{$search}%");
            });
        });

        $query->when($request->status, fn ($q, $status) => $q->where('status', $status));
        $query->when($request->barangay, fn ($q, $barangay) => $q->where('barangay', $barangay));
        $query->when($request->classification_id, fn ($q, $classificationId) => $q->where('classification_id', $classificationId));

        return view('applications.index', [
            'applications' => $query->latest()->paginate(10)->withQueryString(),
            'classifications' => Classification::orderBy('name')->get(),
            'barangays' => BeneficiaryApplication::where('is_synthetic', false)
                ->select('barangay')->distinct()->orderBy('barangay')->pluck('barangay'),
        ]);
    }

    public function show(BeneficiaryApplication $application, AiPrioritizationService $scoring)
    {
        abort_if($application->is_synthetic, 404);
        $application->load('classification', 'reviewer', 'masterList');

        return view('applications.show', [
            'application' => $application,
            'score' => $scoring->scoreApplication($application),
            'mlRecommendation' => $application->aiPriorityRecommendations()
                ->whereHas('model', fn ($query) => $query->where('is_demo', false)->where('is_approved', true))
                ->with('model')->latest('generated_at')->first(),
            'activeRealModel' => AiModel::query()
                ->where('is_demo', false)->where('is_approved', true)->where('is_active', true)->exists(),
            'latestPriorityReview' => $application->humanReviewDecisions()->with('reviewer')->latest('reviewed_at')->first(),
        ]);
    }

    public function approve(BeneficiaryApplication $application, AiPrioritizationService $scoring)
    {
        if ($application->is_synthetic) {
            return back()->with('info', 'Synthetic demo applications cannot be approved or added to the master list.');
        }

        if ($application->status === 'Approved') {
            return back()->with('info', 'This application is already approved.');
        }

        $temporaryPassword = null;

        DB::transaction(function () use ($application, $scoring, &$temporaryPassword) {
            $application->load('classification');
            $score = $scoring->scoreApplication($application);

            $application->update([
                'status' => 'Approved',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'remarks' => request('remarks'),
            ]);

            $masterList = MasterList::firstOrCreate(
                ['beneficiary_application_id' => $application->id],
                [
                    'full_name' => $application->full_name,
                    'barangay' => $application->barangay,
                    'classification_id' => $application->classification_id,
                    'monthly_income' => $application->monthly_income,
                    'household_size' => $application->household_size,
                    'employment_status' => $application->employment_status,
                    'socio_economic_score' => $score,
                    'ai_priority_score' => $score,
                    'approval_status' => 'Approved',
                    'created_by' => auth()->id(),
                ]
            );

            $beneficiaryRole = Role::where('name', 'Beneficiary')->firstOrFail();
            $temporaryPassword = Str::random(10);
            $email = $application->email ?: 'beneficiary' . $application->id . '@local.test';
            $username = $application->email ?: 'beneficiary_' . $application->id;

            $user = User::firstOrCreate(
                ['beneficiary_application_id' => $application->id],
                [
                    'role_id' => $beneficiaryRole->id,
                    'master_list_id' => $masterList->id,
                    'name' => $application->full_name,
                    'first_name' => $application->first_name,
                    'last_name' => $application->last_name,
                    'email' => $email,
                    'username' => $username,
                    'password' => Hash::make($temporaryPassword),
                    'status' => 'Active',
                ]
            );

            $user->update([
                'role_id' => $beneficiaryRole->id,
                'master_list_id' => $masterList->id,
                'status' => 'Active',
            ]);

            UserNotification::create([
                'user_id' => $user->id,
                'title' => 'Application Approved',
                'message' => 'Your beneficiary application has been approved. You may now log in to your beneficiary account.',
            ]);

            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'Application Approved',
                'description' => 'Approved application ID ' . $application->id . ' and created beneficiary account.',
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
        });

        return redirect()->route('applications.show', $application)->with('success', 'Application approved. Temporary password: ' . $temporaryPassword);
    }

    public function reject(Request $request, BeneficiaryApplication $application)
    {
        if ($application->is_synthetic) {
            return back()->with('info', 'Synthetic demo applications cannot be rejected as real cases.');
        }

        $data = $request->validate([
            'remarks' => ['required', 'string', 'max:2000'],
        ]);

        $application->update([
            'status' => 'Rejected',
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'remarks' => $data['remarks'],
        ]);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Application Rejected',
            'description' => 'Rejected application ID ' . $application->id . '.',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('applications.show', $application)->with('success', 'Application rejected.');
    }

    public function document(BeneficiaryApplication $application)
    {
        abort_if($application->is_synthetic, 404);
        abort_unless($application->supporting_document && Storage::exists($application->supporting_document), 404);

        return Storage::download($application->supporting_document);
    }
}
