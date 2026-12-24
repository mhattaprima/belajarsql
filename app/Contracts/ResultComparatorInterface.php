<?php

namespace App\Contracts;

use App\DTO\ComparisonResult;
use App\DTO\SandboxExecutionResult;

interface ResultComparatorInterface
{
    public function compare(
        SandboxExecutionResult $expected,
        SandboxExecutionResult $actual,
        bool $orderSensitive = false,
        bool $columnNamesStrict = false,
    ): ComparisonResult;
}
