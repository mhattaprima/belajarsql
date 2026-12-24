<?php

namespace App\Contracts;

use App\DTO\SqlGuardResult;

interface SqlGuardInterface
{
    public function inspect(string $sql, string $mode = 'read'): SqlGuardResult;
}
