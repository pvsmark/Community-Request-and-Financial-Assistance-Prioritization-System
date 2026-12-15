<?php

namespace App\Services\PhpMl;

use InvalidArgumentException;
use Random\Engine\Mt19937;
use Random\Randomizer;
use RuntimeException;

/**
 * Small multiclass CART classifier using Gini impurity.
 * Categorical columns use equality splits; numeric columns use thresholds.
 * Designed for auditable, moderately sized tabular training datasets.
 */
final class ClassificationTree
{
    private ?array $root = null;

    public function __construct(
        private readonly int $maxDepth = 6,
        private readonly int $minLeaf = 3,
        private readonly ?int $maxFeatures = null,
        private readonly int $seed = 42,
    ) {
        if ($maxDepth < 1 || $minLeaf < 1 || ($maxFeatures !== null && $maxFeatures < 1)) {
            throw new InvalidArgumentException('Invalid tree hyperparameters.');
        }
    }

    public function train(array $samples, array $labels): void
    {
        if (count($samples) !== count($labels) || count($samples) < 2) {
            throw new InvalidArgumentException('A tree requires aligned nonempty samples and labels.');
        }

        $columns = count($samples[0]);
        if ($columns < 1) {
            throw new InvalidArgumentException('Samples must have columns.');
        }
        foreach ($samples as $sample) {
            if (! is_array($sample) || count($sample) !== $columns) {
                throw new InvalidArgumentException('ML samples must have the same number of columns.');
            }
            foreach ($sample as $cell) {
                if (! is_string($cell) && ! is_int($cell) && ! is_float($cell)) {
                    throw new InvalidArgumentException('ML features must be scalar.');
                }
            }
        }
        foreach ($labels as $label) {
            if (! is_string($label) || $label === '') {
                throw new InvalidArgumentException('ML labels must be nonempty strings.');
            }
        }

        $rng = new Randomizer(new Mt19937($this->seed));
        $this->root = $this->grow(array_values($samples), array_values($labels), 0, $rng);
    }

    public function probabilities(array $sample): array
    {
        if ($this->root === null) {
            throw new RuntimeException('Classification tree has not been trained.');
        }
        $node = $this->root;
        while (isset($node['column'])) {
            $column = $node['column'];
            if (! array_key_exists($column, $sample)) {
                throw new InvalidArgumentException('Inference sample lacks a feature column.');
            }
            $left = $node['kind'] === 'numeric'
                ? (float) $sample[$column] <= (float) $node['value']
                : (string) $sample[$column] === (string) $node['value'];
            $node = $left ? $node['left'] : $node['right'];
        }

        $counts = $node['counts'];
        $sum = array_sum($counts);
        if ($sum === 0) {
            throw new RuntimeException('Classification tree has an empty leaf.');
        }

        $probabilities = [];
        foreach ($counts as $label => $count) {
            $probabilities[$label] = $count / $sum;
        }
        return $probabilities;
    }

    public function export(): array
    {
        if ($this->root === null) {
            throw new RuntimeException('Cannot export an untrained tree.');
        }
        return ['root' => $this->root];
    }

    public static function fromExport(array $payload): self
    {
        if (! isset($payload['root']) || ! is_array($payload['root'])) {
            throw new InvalidArgumentException('Invalid CART model payload.');
        }
        $tree = new self();
        $tree->root = $payload['root'];
        return $tree;
    }

    private function grow(array $samples, array $labels, int $depth, Randomizer $rng): array
    {
        $counts = array_count_values($labels);
        ksort($counts);
        $total = count($labels);

        if ($depth >= $this->maxDepth || count($counts) === 1 || $total < $this->minLeaf * 2) {
            return ['counts' => $counts];
        }

        $parentImpurity = $this->gini($counts);
        $columns = range(0, count($samples[0]) - 1);
        if ($this->maxFeatures !== null && $this->maxFeatures < count($columns)) {
            $columns = array_slice($rng->shuffleArray($columns), 0, $this->maxFeatures);
        }

        $best = null;
        $bestImpurity = $parentImpurity;

        foreach ($columns as $column) {
            $numeric = is_int($samples[0][$column]) || is_float($samples[0][$column]);
            $values = array_values(array_unique(array_column($samples, $column), SORT_REGULAR));
            if (count($values) < 2) {
                continue;
            }

            if ($numeric) {
                sort($values, SORT_NUMERIC);
                $values = array_map(
                    static fn ($left, $right): float => ((float) $left + (float) $right) / 2,
                    array_slice($values, 0, -1),
                    array_slice($values, 1)
                );
                // Limit candidate thresholds for large income datasets.
                if (count($values) > 48) {
                    $step = (count($values) - 1) / 47;
                    $values = array_map(
                        static fn (int $i): float => $values[(int) round($i * $step)],
                        range(0, 47)
                    );
                }
            }

            foreach ($values as $value) {
                $leftCounts = [];
                $rightCounts = [];
                foreach ($samples as $row => $sample) {
                    $left = $numeric
                        ? (float) $sample[$column] <= (float) $value
                        : (string) $sample[$column] === (string) $value;
                    $bucket = $left ? 'left' : 'right';
                    if ($bucket === 'left') {
                        $label = $labels[$row];
                        $leftCounts[$label] = ($leftCounts[$label] ?? 0) + 1;
                    } else {
                        $label = $labels[$row];
                        $rightCounts[$label] = ($rightCounts[$label] ?? 0) + 1;
                    }
                }

                $leftTotal = array_sum($leftCounts);
                $rightTotal = array_sum($rightCounts);
                if ($leftTotal < $this->minLeaf || $rightTotal < $this->minLeaf) {
                    continue;
                }

                $impurity = ($leftTotal / $total) * $this->gini($leftCounts)
                    + ($rightTotal / $total) * $this->gini($rightCounts);
                if ($impurity < $bestImpurity - 1e-9) {
                    $bestImpurity = $impurity;
                    $best = ['column' => $column, 'kind' => $numeric ? 'numeric' : 'category', 'value' => $value];
                }
            }
        }

        if ($best === null) {
            return ['counts' => $counts];
        }

        $leftSamples = $leftLabels = $rightSamples = $rightLabels = [];
        foreach ($samples as $row => $sample) {
            $isLeft = $best['kind'] === 'numeric'
                ? (float) $sample[$best['column']] <= (float) $best['value']
                : (string) $sample[$best['column']] === (string) $best['value'];
            if ($isLeft) {
                $leftSamples[] = $sample;
                $leftLabels[] = $labels[$row];
            } else {
                $rightSamples[] = $sample;
                $rightLabels[] = $labels[$row];
            }
        }

        return $best + [
            'left' => $this->grow($leftSamples, $leftLabels, $depth + 1, $rng),
            'right' => $this->grow($rightSamples, $rightLabels, $depth + 1, $rng),
        ];
    }

    private function gini(array $counts): float
    {
        $total = array_sum($counts);
        if ($total === 0) {
            return 0;
        }
        $sumSquared = 0.0;
        foreach ($counts as $count) {
            $p = $count / $total;
            $sumSquared += $p * $p;
        }
        return 1 - $sumSquared;
    }
}
