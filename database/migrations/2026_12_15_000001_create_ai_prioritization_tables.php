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
            $table->string('model_type', 50);
            $table->string('version', 80);
            $table->string('model_file');
            $table->decimal('accuracy', 5, 4)->nullable();
            $table->decimal('macro_f1', 5, 4)->nullable();
            $table->unsignedInteger('training_count');
            $table->unsignedInteger('validation_count');
            $table->boolean('is_active')->default(false)->index();
            $table->timestamp('trained_at');
            $table->timestamps();

            $table->unique(['model_type', 'version']);
        });

        Schema::create('ai_priority_recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('beneficiary_application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ai_model_id')->constrained('ai_models')->restrictOnDelete();
            $table->string('predicted_priority_level', 50);
            $table->decimal('confidence', 5, 4);
            $table->json('input_features');
            $table->json('class_probabilities');
            $table->json('factors_used');
            $table->timestamp('generated_at');
            $table->timestamps();

            $table->index(['beneficiary_application_id', 'generated_at'], 'ai_recommendations_app_date');
        });

        Schema::create('human_review_decisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('beneficiary_application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ai_priority_recommendation_id')->nullable()
                ->constrained('ai_priority_recommendations')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('final_priority_level', 50);
            $table->text('reason');
            $table->timestamp('reviewed_at');
            $table->timestamps();

            $table->index(['beneficiary_application_id', 'reviewed_at'], 'ai_human_reviews_app_date');
        });

        Schema::create('ai_training_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('beneficiary_application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('human_review_decision_id')->unique()->constrained()->cascadeOnDelete();
            $table->json('features');
            $table->string('target_priority_level', 50);
            $table->string('training_batch', 80)->nullable()->index();
            $table->timestamps();

            $table->index(['beneficiary_application_id', 'created_at'], 'ai_training_app_date');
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
