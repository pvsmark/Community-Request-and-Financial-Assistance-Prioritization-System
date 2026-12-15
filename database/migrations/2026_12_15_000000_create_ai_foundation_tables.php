<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_models', function (Blueprint $table) {
            $table->id();
            $table->string('model_name', 100);
            $table->string('model_type', 100);
            $table->string('version', 50);
            $table->string('model_path');
            $table->decimal('accuracy', 5, 4)->nullable();
            $table->decimal('precision_score', 5, 4)->nullable();
            $table->decimal('recall_score', 5, 4)->nullable();
            $table->decimal('f1_score', 5, 4)->nullable();
            $table->unsignedInteger('training_records_count')->default(0);
            $table->string('status', 50)->default('Active')->index();
            $table->timestamp('trained_at')->nullable();
            $table->timestamps();

            $table->unique(['model_type', 'version']);
        });

        Schema::create('ai_priority_recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('beneficiary_application_id')->constrained('beneficiary_applications')->restrictOnDelete();
            $table->foreignId('ai_model_id')->constrained('ai_models')->restrictOnDelete();
            $table->decimal('predicted_priority_score', 8, 2);
            $table->string('predicted_priority_level', 100);
            $table->decimal('confidence_score', 5, 4)->nullable();
            $table->json('main_factors')->nullable();
            $table->json('input_features')->nullable();
            $table->json('model_output')->nullable();
            $table->string('recommendation_status', 50)->default('Generated')->index();
            $table->timestamp('generated_at')->nullable();
            $table->timestamps();

            $table->index(['beneficiary_application_id', 'generated_at'], 'ai_recommendations_application_date_idx');
        });

        Schema::create('human_review_decisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('beneficiary_application_id')->constrained('beneficiary_applications')->restrictOnDelete();
            $table->foreignId('ai_priority_recommendation_id')->nullable()
                ->constrained('ai_priority_recommendations')->nullOnDelete();
            $table->foreignId('reviewed_by')->constrained('users')->restrictOnDelete();
            $table->string('final_decision', 50);
            $table->decimal('final_priority_score', 8, 2)->nullable();
            $table->string('final_priority_level', 100)->nullable();
            $table->boolean('is_override')->default(false);
            $table->text('override_reason')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['beneficiary_application_id', 'reviewed_at'], 'human_reviews_application_date_idx');
        });

        Schema::create('ai_training_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('beneficiary_application_id')->constrained('beneficiary_applications')->restrictOnDelete();
            $table->foreignId('human_review_decision_id')->constrained('human_review_decisions')->restrictOnDelete();
            $table->decimal('monthly_income', 12, 2);
            $table->unsignedInteger('household_size');
            $table->string('classification')->nullable();
            $table->string('employment_status')->nullable();
            $table->unsignedInteger('reason_length')->default(0);
            $table->string('target_priority_level', 100);
            $table->decimal('target_priority_score', 8, 2)->nullable();
            $table->boolean('is_included_in_training')->default(true);
            $table->string('training_batch', 100)->nullable()->index();
            $table->timestamps();

            $table->index(['human_review_decision_id', 'training_batch'], 'ai_training_review_batch_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_training_records');
        Schema::dropIfExists('human_review_decisions');
        Schema::dropIfExists('ai_priority_recommendations');
        Schema::dropIfExists('ai_models');
    }
};
