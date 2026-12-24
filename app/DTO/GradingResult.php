<?php

namespace App\DTO;

final readonly class GradingResult
{
    public function __construct(
        public bool $passed,
        public string $feedbackCode,
        public string $message,
        public ?SandboxExecutionResult $execution = null,
        public ?string $explanationHtml = null,
        public ?string $solutionSql = null,
    ) {}
}
