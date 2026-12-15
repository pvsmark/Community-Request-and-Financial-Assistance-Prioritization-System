<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // New migration so an existing Phase 2 SQLite database is upgraded safely.
        Schema::table('beneficiary_applications', function (Blueprint $table): void {
            $table->boolean('is_synthetic')->default(false);
        });

        Schema::table('ai_training_records', function (Blueprint $table): void {
            $table->boolean('is_synthetic')->default(false);
        });

        Schema::table('ai_models', function (Blueprint $table): void {
            $table->boolean('is_demo')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('ai_models', function (Blueprint $table): void {
            $table->dropColumn('is_demo');
        });

        Schema::table('ai_training_records', function (Blueprint $table): void {
            $table->dropColumn('is_synthetic');
        });

        Schema::table('beneficiary_applications', function (Blueprint $table): void {
            $table->dropColumn('is_synthetic');
        });
    }
};
