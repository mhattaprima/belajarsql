<?php

namespace App\Services\Sql;

use App\Contracts\SandboxExecutorInterface;
use App\DTO\SandboxExecutionResult;
use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use PDO;
use PDOException;
use PDOStatement;
use Throwable;

class MySqlSandboxExecutor implements SandboxExecutorInterface
{
    public function __construct(
        private readonly string $connectionName = 'mysql_sandbox',
        private readonly int $maxExecutionTimeMs = 2000,
    ) {}

    public function executeRead(string $sql, int $maxRows = 200): SandboxExecutionResult
    {
        $connection = DB::connection($this->connectionName);
        $pdo = $connection->getPdo();
        $startedAt = hrtime(true);

        $this->applyExecutionTimeout($pdo);
        $connection->beginTransaction();

        try {
            $statement = $pdo->query($sql);
            if ($statement === false) {
                return SandboxExecutionResult::failed(
                    mode: 'read',
                    errorType: 'runtime',
                    errorMessage: 'Query gagal dijalankan di sandbox.',
                    executionMs: $this->elapsedMs($startedAt),
                );
            }

            [$columns, $rows, $truncated] = $this->fetchStatementResult($statement, $maxRows);

            return new SandboxExecutionResult(
                ok: true,
                mode: 'read',
                columns: $columns,
                rows: $rows,
                rowCount: count($rows),
                affectedRows: null,
                truncated: $truncated,
                executionMs: $this->elapsedMs($startedAt),
                explainRows: null,
            );
        } catch (PDOException|QueryException $e) {
            return $this->mapDatabaseException($e, 'read', $this->elapsedMs($startedAt));
        } finally {
            $this->safeRollback($connection);
        }
    }

    public function executeDml(string $dmlSql, ?string $verificationSql = null, int $maxRows = 200): SandboxExecutionResult
    {
        $connection = DB::connection($this->connectionName);
        $pdo = $connection->getPdo();
        $startedAt = hrtime(true);

        $this->applyExecutionTimeout($pdo);
        $connection->beginTransaction();

        try {
            $affected = $pdo->exec($dmlSql);
            if ($affected === false) {
                return SandboxExecutionResult::failed(
                    mode: 'dml',
                    errorType: 'runtime',
                    errorMessage: 'Perintah DML gagal dijalankan di sandbox.',
                    executionMs: $this->elapsedMs($startedAt),
                );
            }

            $columns = [];
            $rows = [];
            $truncated = false;

            if ($verificationSql !== null && trim($verificationSql) !== '') {
                $verificationStmt = $pdo->query($verificationSql);
                if ($verificationStmt !== false) {
                    [$columns, $rows, $truncated] = $this->fetchStatementResult($verificationStmt, $maxRows);
                }
            }

            return new SandboxExecutionResult(
                ok: true,
                mode: 'dml',
                columns: $columns,
                rows: $rows,
                rowCount: count($rows),
                affectedRows: (int) $affected,
                truncated: $truncated,
                executionMs: $this->elapsedMs($startedAt),
                explainRows: null,
            );
        } catch (PDOException|QueryException $e) {
            return $this->mapDatabaseException($e, 'dml', $this->elapsedMs($startedAt));
        } finally {
            $this->safeRollback($connection);
        }
    }

    public function executeExplain(string $sql, int $maxRows = 200): SandboxExecutionResult
    {
        $connection = DB::connection($this->connectionName);
        $pdo = $connection->getPdo();
        $startedAt = hrtime(true);

        $this->applyExecutionTimeout($pdo);
        $connection->beginTransaction();

        try {
            $statement = $pdo->query($sql);
            if ($statement === false) {
                return SandboxExecutionResult::failed(
                    mode: 'explain',
                    errorType: 'runtime',
                    errorMessage: 'Query gagal dijalankan di sandbox.',
                    executionMs: $this->elapsedMs($startedAt),
                );
            }

            [$columns, $rows, $truncated] = $this->fetchStatementResult($statement, $maxRows);

            $explainStmt = $pdo->query('EXPLAIN '.$sql);
            $explainRows = [];
            if ($explainStmt !== false) {
                /** @var list<array<string, mixed>> $fetchedExplain */
                $fetchedExplain = $explainStmt->fetchAll(PDO::FETCH_ASSOC);
                $explainStmt->closeCursor();
                $explainRows = $fetchedExplain;
            }

            return new SandboxExecutionResult(
                ok: true,
                mode: 'explain',
                columns: $columns,
                rows: $rows,
                rowCount: count($rows),
                affectedRows: null,
                truncated: $truncated,
                executionMs: $this->elapsedMs($startedAt),
                explainRows: $explainRows,
            );
        } catch (PDOException|QueryException $e) {
            return $this->mapDatabaseException($e, 'explain', $this->elapsedMs($startedAt));
        } finally {
            $this->safeRollback($connection);
        }
    }

    /**
     * @return array{0: list<string>, 1: list<list<mixed>>, 2: bool}
     */
    private function fetchStatementResult(PDOStatement $statement, int $maxRows): array
    {
        $columnCount = $statement->columnCount();
        $columns = [];

        for ($i = 0; $i < $columnCount; $i++) {
            $meta = $statement->getColumnMeta($i);
            $columns[] = is_array($meta) && isset($meta['name'])
                ? (string) $meta['name']
                : 'col_'.$i;
        }

        $rows = [];
        $truncated = false;

        while (($row = $statement->fetch(PDO::FETCH_NUM)) !== false) {
            if (count($rows) >= $maxRows) {
                $truncated = true;

                break;
            }

            /** @var list<mixed> $row */
            $rows[] = array_values($row);
        }

        $statement->closeCursor();

        return [$columns, $rows, $truncated];
    }

    private function applyExecutionTimeout(PDO $pdo): void
    {
        $timeout = max(100, $this->maxExecutionTimeMs);
        $pdo->exec('SET SESSION max_execution_time = '.$timeout);
    }

    private function safeRollback(Connection $connection): void
    {
        try {
            if ($connection->transactionLevel() > 0) {
                $connection->rollBack();
            }
        } catch (Throwable) {
            // Connection may already be closed after a fatal error.
        }
    }

    private function mapDatabaseException(PDOException|QueryException $e, string $mode, int $executionMs): SandboxExecutionResult
    {
        $errorInfo = $e->errorInfo ?? [];
        $driverCode = isset($errorInfo[1]) ? (int) $errorInfo[1] : 0;
        $driverMessage = isset($errorInfo[2]) ? (string) $errorInfo[2] : $e->getMessage();

        if ($driverCode === 1064) {
            return SandboxExecutionResult::failed(
                mode: $mode,
                errorType: 'syntax',
                errorMessage: 'Kesalahan sintaks SQL: '.$this->sanitizeErrorMessage($driverMessage),
                executionMs: $executionMs,
            );
        }

        if ($driverCode === 3024) {
            return SandboxExecutionResult::failed(
                mode: $mode,
                errorType: 'runtime',
                errorMessage: 'Query melebihi batas waktu eksekusi (2 detik). Sederhanakan query atau tambahkan filter yang lebih spesifik.',
                executionMs: $executionMs,
            );
        }

        if ($driverCode === 1146) {
            return SandboxExecutionResult::failed(
                mode: $mode,
                errorType: 'runtime',
                errorMessage: 'Tabel tidak ditemukan di database sandbox TokoKita: '.$this->sanitizeErrorMessage($driverMessage),
                executionMs: $executionMs,
            );
        }

        if ($driverCode === 1054) {
            return SandboxExecutionResult::failed(
                mode: $mode,
                errorType: 'runtime',
                errorMessage: 'Kolom tidak ditemukan: '.$this->sanitizeErrorMessage($driverMessage),
                executionMs: $executionMs,
            );
        }

        return SandboxExecutionResult::failed(
            mode: $mode,
            errorType: 'runtime',
            errorMessage: 'Kesalahan eksekusi SQL: '.$this->sanitizeErrorMessage($driverMessage),
            executionMs: $executionMs,
        );
    }

    private function sanitizeErrorMessage(string $message): string
    {
        $cleaned = preg_replace('/\b[a-z0-9_]+_sandbox(?:_testing)?\./i', '', $message) ?? $message;

        return trim($cleaned);
    }

    private function elapsedMs(int $startedAtNs): int
    {
        return (int) round((hrtime(true) - $startedAtNs) / 1_000_000);
    }
}
