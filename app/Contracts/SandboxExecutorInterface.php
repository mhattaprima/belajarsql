<?php

namespace App\Contracts;

use App\DTO\SandboxExecutionResult;

interface SandboxExecutorInterface
{
    public function executeRead(string $sql, int $maxRows = 200): SandboxExecutionResult;

    public function executeDml(string $dmlSql, ?string $verificationSql = null, int $maxRows = 200): SandboxExecutionResult;

    public function executeExplain(string $sql, int $maxRows = 200): SandboxExecutionResult;
}
