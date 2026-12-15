<?php

namespace App\Http\Controllers;

use App\Enums\PriorityLevel;
use App\Models\AuditLog;
use App\Models\AiTrainingRecord;
use App\Models\BeneficiaryApplication;
use App\Models\HumanReviewDecision;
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
}
