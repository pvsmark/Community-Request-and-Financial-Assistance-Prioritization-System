<?php

namespace App\Services\PhpMl;

use InvalidArgumentException;
use Random\Engine\Mt19937;
use Random\Randomizer;
use RuntimeException;

/** Bootstrap-aggregated CART trees with per-node random feature subsampling. */
final class RandomForest
{
    /** @var list<ClassificationTree> */
    private array $trees = [];

    public function __construct(
        private readonly int $estimators = 60,
        private readonly int $maxDepth = 8,
        private readonly int $minLeaf = 3,
        private readonly int $seed = 42,
    ) {
        if ($estimators < 1 || $maxDepth < 1 || $minLeaf < 1) {
            throw new InvalidArgumentException('Invalid forest hyperparameters.');
        }
    }

    public function train(array $samples, array $labels): void
    {
        $total = count($samples);
        if ($total < 2 || $total !== count($labels)) {
            throw new InvalidArgumentException('A forest needs aligned nonempty samples and labels.');
        }
        $columns = count($samples[0]);
        if ($columns < 1) {
            throw new InvalidArgumentException('Samples must contain features.');
        }

        $this->trees = [];
        $rng = new Randomizer(new Mt19937($this->seed));
        $maxFeatures = max(1, (int) floor(sqrt($columns)));
        for ($n = 0; $n < $this->estimators; $n++) {
            $bootSamples = [];
            $bootLabels = [];
            for ($i = 0; $i < $total; $i++) {
                $index = $rng->getInt(0, $total - 1);
                $bootSamples[] = $samples[$index];
                $bootLabels[] = $labels[$index];
            }

            $tree = new ClassificationTree($this->maxDepth, $this->minLeaf, $maxFeatures, $this->seed + $n);
            $tree->train($bootSamples, $bootLabels);
            $this->trees[] = $tree;
        }
    }

    public function probabilities(array $sample): array
    {
        if ($this->trees === []) {
            throw new RuntimeException('Random forest has not been trained.');
        }

        $sums = [];
        foreach ($this->trees as $tree) {
            foreach ($tree->probabilities($sample) as $label => $p) {
                $sums[$label] = ($sums[$label] ?? 0.0) + $p;
            }
        }
        ksort($sums);
        foreach ($sums as &$value) {
            $value /= count($this->trees);
        }
        unset($value);

        return $sums;
    }

    public function export(): array
    {
        if ($this->trees === []) {
            throw new RuntimeException('Cannot export an untrained forest.');
        }
        return ['trees' => array_map(static fn (ClassificationTree $tree): array => $tree->export(), $this->trees)];
    }

    public static function fromExport(array $payload): self
    {
        if (empty($payload['trees']) || ! is_array($payload['trees'])) {
            throw new InvalidArgumentException('Invalid random forest model payload.');
        }
        $forest = new self(count($payload['trees']));
        foreach ($payload['trees'] as $tree) {
            $forest->trees[] = ClassificationTree::fromExport($tree);
        }
        return $forest;
    }
}
