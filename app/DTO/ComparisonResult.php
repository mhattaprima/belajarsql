<?php

namespace App\DTO;

final readonly class ComparisonResult
{
    public function __construct(
        public bool $passed,
        public string $feedbackCode,
        public string $message,
    ) {}

    public static function pass(string $message = 'Tepat! Hasil query kamu sesuai dengan yang diharapkan.'): self
    {
        return new self(
            passed: true,
            feedbackCode: 'passed',
            message: $message,
        );
    }

    public static function fail(string $feedbackCode, string $message): self
    {
        return new self(
            passed: false,
            feedbackCode: $feedbackCode,
            message: $message,
        );
    }
}
