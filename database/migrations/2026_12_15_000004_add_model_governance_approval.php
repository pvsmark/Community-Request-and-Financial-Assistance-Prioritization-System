<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Existing models are NOT presumed reviewed or safe to deploy.
        Schema::table('ai_models', function (Blueprint $table): void {
            $table->boolean('is_approved')->default(false)->index();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('approval_note')->nullable();
            $table->string('validation_reference', 500)->nullable();
        });

        // Explicitly disable old real models that were automatically activated.
        \Illuminate\Support\Facades\DB::table('ai_models')
            ->where('is_demo', false)->update(['is_active' => false]);
    }

    public function down(): void
    {
        Schema::table('ai_models', function (Blueprint $table): void {
            $table->dropForeign(['approved_by']);
            $table->dropColumn([
                'is_approved', 'approved_by', 'approved_at',
                'approval_note', 'validation_reference',
            ]);
        });
    }
};
