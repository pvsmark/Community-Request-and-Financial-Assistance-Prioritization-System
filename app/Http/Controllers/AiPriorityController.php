<?php

namespace App\Http\Controllers;

use App\Enums\PriorityLevel;
use App\Models\AuditLog;
use App\Models\AiTrainingRecord;
use App\Models\BeneficiaryApplication;
use App\Models\HumanReviewDecision;
use App\Services\RealTrainingDataPolicy;
use App\Services\AiFeatureExtractor;
use App\Services\AiModelInferenceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use RuntimeException;

class AiPriorityController extends Controller
{
    public function recommend(
        BeneficiaryApplication $application,
        AiModelInferenceService $models,
        AiFeatureExtractor $extractor
    ): RedirectResponse {
        abort_if($application->is_synthetic, 404);

        try {
            $models->recommend($application, $extractor);
        } catch (RuntimeException $exception) {
            return redirect()->route('applications.show', $application)
                ->with('info', $exception->getMessage());
        }

        return redirect()->route('applications.show', $application)
            ->with('success', 'A new advisory model recommendation has been recorded.');
    }

    public function review(
        Request $request,
        BeneficiaryApplication $application,
        AiFeatureExtractor $extractor
    ): RedirectResponse {
        if ($application->is_synthetic) {
            return redirect()->route('applications.show', $application)
                ->with('info', 'Synthetic demo records cannot be assigned real human-review labels.');
        }

        $data = $request->validate([
            'priority_level' => ['required', Rule::in(PriorityLevel::values())],
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        DB::transaction(function () use ($application, $extractor, $data, $request): void {
            $recommendation = $application->aiPriorityRecommendations()
                ->latest('generated_at')->first();

            $review = HumanReviewDecision::create([
                'beneficiary_application_id' => $application->id,
                'ai_priority_recommendation_id' => $recommendation?->id,
                'reviewed_by' => $request->user()->id,
                'final_priority_level' => $data['priority_level'],
                'reason' => $data['reason'],
                'reviewed_at' => now(),
            ]);

            AiTrainingRecord::create([
                'beneficiary_application_id' => $application->id,
                'human_review_decision_id' => $review->id,
                'features' => $extractor->extract($application),
                'target_priority_level' => $data['priority_level'],
            ]);

            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'Priority Label Reviewed',
                'description' => 'Application ID ' . $application->id . ' human-labelled as ' . $data['priority_level'] . '.',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        return redirect()->route('applications.show', $application)
            ->with('success', 'Human-reviewed priority label saved. Application approval status was not changed.');
    }


    /**
     * Independent Admin evidence verification is required before a real training
     * record may enter supervised learning. Never self-verify a review.
     */
    public function verify(
        Request $request,
        BeneficiaryApplication $application,
        HumanReviewDecision $review
    ): RedirectResponse {
        if ($review->beneficiary_application_id !== $application->id) {
            abort(404);
        }

        if (! RealTrainingDataPolicy::eligibleApplication($application)) {
            return back()->with('info', 'Synthetic, sample, or unverifiable applications cannot be verified for real ML training.');
        }

        $latest = $application->humanReviewDecisions()->latest('id')->first();
        if ($latest?->id !== $review->id) {
            return back()->with('info', 'Only the current latest human priority review can be independently verified.');
        }

        if ($review->reviewed_by === null || $review->reviewed_by === $request->user()->id
            || $review->verification_status !== 'Pending') {
            return back()->with('info', 'An unverified review must be approved by a different authorized Admin.');
        }

        $data = $request->validate([
            'evidence_checked' => ['required', 'accepted'],
            'verification_note' => ['required', 'string', 'min:20', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $review, $application, $data): void {
            $review->update([
                'verification_status' => 'Verified',
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
                'verification_note' => $data['verification_note'],
            ]);

            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'Priority Training Label Verified',
                'description' => 'Independently verified priority label for application ID '
                    . $application->id . ' and review ID ' . $review->id . '.',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        return redirect()->route('applications.show', $application)
            ->with('success', 'Independent verification saved. The label may now qualify for real ML training.');
    }

}
