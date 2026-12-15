<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_models', function (Blueprint $table): void {
            $table->boolean('is_sandbox_approved')->default(false);
            $table->foreignId('sandbox_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('sandbox_approved_at')->nullable();
            $table->text('sandbox_approval_note')->nullable();
        });

        // Even previously trained artificial models require explicit Admin signoff
        // before they can run in the isolated, local-only experimentation workspace.
        DB::table('ai_models')->where('is_demo', true)->update([
            'is_active' => false,
        ]);
    }

    public function down(): void
    {
        Schema::table('ai_models', function (Blueprint $table): void {
            $table->dropForeign(['sandbox_approved_by']);
            $table->dropColumn([
                'is_sandbox_approved', 'sandbox_approved_by',
                'sandbox_approved_at', 'sandbox_approval_note',
            ]);
        });
    }
};
