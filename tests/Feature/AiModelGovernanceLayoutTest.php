<?php

namespace Tests\Feature;

use App\Models\AiModel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AiModelGovernanceLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_model_tables_are_compact_and_authorization_checkboxes_are_outside_rows(): void
    {
        $this->seed();

        $admin = User::where('email', 'admin@example.test')->firstOrFail();
        $model = AiModel::create([
            'model_type' => 'decision_tree',
            'version' => 'ui-review-test-v1',
            'model_file' => 'decision_tree_ui_review_test_real.json',
            'accuracy' => 0.82,
            'macro_f1' => 0.77,
            'training_count' => 120,
            'validation_count' => 30,
            'is_demo' => false,
            'is_approved' => false,
            'is_active' => false,
            'trained_at' => now(),
        ]);

        $response = $this->actingAs($admin)->get(route('ai.models.index'));

        $response->assertOk()
            ->assertSee('Verified training records')
            ->assertSee('Real-data models')
            ->assertSee('ui-review-test-v1')
            ->assertSee('ML Research Lab')
            ->assertSee('name="acknowledge_synthetic"', false)
            ->assertSee('name="external_validation_reviewed"', false)
            ->assertSee('name="lgu_policy_reviewed"', false)
            ->assertSee('class="ai-check"', false)
            ->assertSee('data-ai-expand="real-review-'.$model->id.'"', false);

        $html = $response->getContent();
        $this->assertNotFalse($html);
        $this->assertSame(2, preg_match_all('/<table\b[^>]*class="ai-table"[^>]*>.*?<\/table>/s', $html, $tables));
        foreach ($tables[0] as $table) {
            // Keep the tables scannable; multiline checkboxes and justification
            // fields belong in accessible details panels below the rows.
            $this->assertStringNotContainsString('<textarea', $table);
            $this->assertStringNotContainsString('type="checkbox"', $table);
        }

        $this->assertStringContainsString(
            '<details class="ai-review-panel" id="real-review-'.$model->id.'">',
            $html
        );
    }

    public function test_sidebar_navigation_uses_separate_scrolling_list_and_logout_area(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@example.test')->firstOrFail();

        $response = $this->actingAs($admin)->get(route('dashboard'));
        $response->assertOk()
            ->assertSee('aria-label="Portal navigation"', false)
            ->assertSee('overscroll-behavior:contain')
            ->assertSee('.sidebar>form{flex:0 0 auto', false)
            ->assertSee('Logout');
    }
}
