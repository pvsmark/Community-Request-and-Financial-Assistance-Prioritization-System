<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('human_review_decisions', function (Blueprint $table): void {
            $table->string('verification_status', 20)->default('Pending')->index();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('verification_note')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('human_review_decisions', function (Blueprint $table): void {
            $table->dropForeign(['verified_by']);
            $table->dropColumn([
                'verification_status', 'verified_by', 'verified_at', 'verification_note',
            ]);
        });
    }
};
