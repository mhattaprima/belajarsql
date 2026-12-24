<?php

namespace App\DTO;

final readonly class SqlGuardResult
{
    public function __construct(
        public bool $valid,
        public ?string $normalizedSql = null,
        public ?string $statementType = null,
        public ?string $errorMessage = null,
    ) {}

    public static function allow(string $normalizedSql, string $statementType): self
    {
        return new self(
            valid: true,
            normalizedSql: $normalizedSql,
            statementType: $statementType,
        );
    }

    public static function deny(string $errorMessage): self
    {
        return new self(
            valid: false,
            errorMessage: $errorMessage,
        );
    }
}
