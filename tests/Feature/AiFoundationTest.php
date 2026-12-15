<?php

namespace Tests\Feature;

use App\Enums\PriorityLevel;
use App\Models\AiModel;
use App\Models\AiPriorityRecommendation;
use App\Models\AiTrainingRecord;
use App\Models\BeneficiaryApplication;
use App\Models\HumanReviewDecision;
use App\Services\AiTrainingEligibility;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AiFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_ai_foundation_tables_and_key_columns_exist(): void
    {
        $this->assertTrue(Schema::hasColumns('ai_models', ['model_name', 'model_type', 'version', 'model_path', 'accuracy', 'precision_score', 'recall_score', 'f1_score']));
        $this->assertTrue(Schema::hasColumns('ai_priority_recommendations', ['beneficiary_application_id', 'ai_model_id', 'predicted_priority_score', 'predicted_priority_level', 'confidence_score', 'main_factors', 'input_features']));
        $this->assertTrue(Schema::hasColumns('human_review_decisions', ['beneficiary_application_id', 'ai_priority_recommendation_id', 'reviewed_by', 'final_decision', 'final_priority_level', 'is_override', 'override_reason']));
        $this->assertTrue(Schema::hasColumns('ai_training_records', ['beneficiary_application_id', 'human_review_decision_id', 'target_priority_level', 'is_included_in_training', 'training_batch']));
    }

    public function test_ai_model_relationships_are_connected(): void
    {
        $this->assertInstanceOf(HasMany::class, (new BeneficiaryApplication())->aiPriorityRecommendations());
        $this->assertInstanceOf(HasMany::class, (new AiModel())->recommendations());
        $this->assertInstanceOf(BelongsTo::class, (new AiPriorityRecommendation())->aiModel());
        $this->assertInstanceOf(BelongsTo::class, (new HumanReviewDecision())->recommendation());
        $this->assertInstanceOf(BelongsTo::class, (new AiTrainingRecord())->humanReviewDecision());
    }

    public function test_priority_taxonomy_matches_capstone_paper(): void
    {
        $this->assertSame(['Low', 'Moderate', 'High', 'Very High'], PriorityLevel::values());
    }

    public function test_training_policy_requires_explicit_human_priority_label(): void
    {
        $policy = new AiTrainingEligibility();
        $review = new HumanReviewDecision(['reviewed_by' => 1, 'reviewed_at' => now(), 'final_decision' => 'Approved', 'final_priority_level' => null]);
        $this->assertFalse($policy->eligible($review));
        $review->final_priority_level = 'High';
        $this->assertTrue($policy->eligible($review));
        $review->is_override = true;
        $this->assertFalse($policy->eligible($review));
        $review->override_reason = 'Verified urgency requires adjustment.';
        $this->assertTrue($policy->eligible($review));
    }
}
