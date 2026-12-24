<?php

namespace App\Services\Grading;

use App\Contracts\GradingStrategyInterface;
use InvalidArgumentException;

class GradingStrategyRegistry
{
    /**
     * @var list<GradingStrategyInterface>
     */
    private readonly array $strategies;

    /**
     * @param  iterable<GradingStrategyInterface>  $strategies
     */
    public function __construct(iterable $strategies)
    {
        $list = [];
        foreach ($strategies as $strategy) {
            $list[] = $strategy;
        }
        $this->strategies = $list;
    }

    public function resolve(string $type): GradingStrategyInterface
    {
        foreach ($this->strategies as $strategy) {
            if ($strategy->supports($type)) {
                return $strategy;
            }
        }

        throw new InvalidArgumentException("Tidak ada strategi penilaian untuk tipe latihan '{$type}'.");
    }
}
