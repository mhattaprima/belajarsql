<?php

namespace App\Contracts;

use App\DTO\GradingResult;
use App\Models\Exercise;

interface GradingStrategyInterface
{
    public function supports(string $type): bool;

    public function grade(Exercise $exercise, ?string $submittedSql, ?string $selectedOption = null): GradingResult;
}
