<?php

namespace Tests\Unit;

use App\Services\PhpMl\ClassificationTree;
use App\Services\PhpMl\FeatureVector;
use App\Services\PhpMl\ModelCodec;
use App\Services\PhpMl\RandomForest;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class PhpPriorityModelsTest extends TestCase
{
    private function trainingData(): array
    {
        // Artificial unit-test fixture only. Never an operational dataset.
        $samples = $labels = [];
        foreach ([
            ['Very High', 1600, 7, 'PWD', 'Unemployed'],
            ['High', 6000, 5, 'Low Income', 'Part-time'],
            ['Moderate', 11000, 3, 'Medical Assistance', 'Employed'],
            ['Low', 21000, 2, 'Educational Assistance', 'Employed'],
        ] as [$label, $income, $household, $classification, $employment]) {
            for ($i = 0; $i < 15; $i++) {
                $samples[] = [
                    (float) ($income + 40 * $i),
                    $household,
                    $classification,
                    $employment,
                    50 + $i,
                ];
                $labels[] = $label;
            }
        }
        return [$samples, $labels];
    }

    public function test_php_classification_tree_trains_predicts_and_roundtrips_json(): void
    {
        [$samples, $labels] = $this->trainingData();
        $tree = new ClassificationTree(maxDepth: 6, minLeaf: 2);
        $tree->train($samples, $labels);

        $probabilities = $tree->probabilities($samples[0]);
        $this->assertArrayHasKey('Very High', $probabilities);
        $this->assertEqualsWithDelta(1.0, array_sum($probabilities), 0.00001);

        $json = ModelCodec::encode('decision_tree', $tree->export(), false);
        $result = ModelCodec::predict($json, 'decision_tree', false, [
            'monthly_income' => 1600,
            'household_size' => 7,
            'classification' => 'PWD',
            'employment_status' => 'Unemployed',
            'reason_length' => 50,
            'email' => 'unrelated-sensitive-field@example.invalid',
        ]);
        $this->assertSame('Very High', $result['priority_level']);
        $this->assertSame(5, count($result['factors_used']));
        $this->assertGreaterThanOrEqual(0, $result['confidence']);

        $this->expectException(RuntimeException::class);
        ModelCodec::predict($json, 'decision_tree', true, [
            'monthly_income' => 1600,
            'household_size' => 7,
            'classification' => 'PWD',
            'employment_status' => 'Unemployed',
            'reason_length' => 50,
        ]);
    }

    public function test_php_random_forest_train_and_predictions_use_multiple_trees(): void
    {
        [$samples, $labels] = $this->trainingData();
        $forest = new RandomForest(estimators: 25, maxDepth: 6, minLeaf: 2);
        $forest->train($samples, $labels);
        $encoding = ModelCodec::encode('random_forest', $forest->export(), true);
        $result = ModelCodec::predict($encoding, 'random_forest', true, [
            'monthly_income' => 20000,
            'household_size' => 2,
            'classification' => 'Educational Assistance',
            'employment_status' => 'Employed',
            'reason_length' => 55,
        ]);
        $this->assertContains($result['priority_level'], ['Low', 'Moderate', 'High', 'Very High']);
        $this->assertEqualsWithDelta(1.0, array_sum($result['class_probabilities']), 0.01);
        $this->assertCount(25, $forest->export()['trees']);
    }

    public function test_feature_vector_validates_schema_and_excludes_extraneous_fields(): void
    {
        $features = [
            'monthly_income' => '5000',
            'household_size' => 4,
            'classification' => 'Low Income',
            'employment_status' => 'Unemployed',
            'reason_length' => 100,
            'applicant_name' => 'Do not include me',
        ];
        $this->assertCount(5, FeatureVector::fromArray($features));
        $this->assertSame(5000.0, FeatureVector::fromArray($features)[0]);

        $features['monthly_income'] = -20;
        $this->expectException(InvalidArgumentException::class);
        FeatureVector::fromArray($features);
    }
}
