<?php

namespace App\DTO;

final readonly class SandboxExecutionResult
{
    /**
     * @param  list<string>  $columns
     * @param  list<list<mixed>>  $rows
     * @param  list<array<string, mixed>>|null  $explainRows
     */
    public function __construct(
        public bool $ok,
        public string $mode,
        public array $columns = [],
        public array $rows = [],
        public int $rowCount = 0,
        public ?int $affectedRows = null,
        public bool $truncated = false,
        public int $executionMs = 0,
        public ?array $explainRows = null,
        public ?string $errorType = null,
        public ?string $errorMessage = null,
    ) {}

    public static function failed(string $mode, string $errorType, string $errorMessage, int $executionMs = 0): self
    {
        return new self(
            ok: false,
            mode: $mode,
            executionMs: $executionMs,
            errorType: $errorType,
            errorMessage: $errorMessage,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toExerciseRunArray(): array
    {
        if (! $this->ok) {
            return [
                'ok' => false,
                'error_type' => $this->errorType ?? 'runtime',
                'message' => $this->errorMessage ?? 'Terjadi kesalahan saat menjalankan query.',
            ];
        }

        return [
            'ok' => true,
            'mode' => $this->mode,
            'columns' => $this->columns,
            'rows' => $this->rows,
            'row_count' => $this->rowCount,
            'affected_rows' => $this->affectedRows,
            'truncated' => $this->truncated,
            'execution_ms' => $this->executionMs,
            'explain_rows' => $this->explainRows,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toPlaygroundArray(): array
    {
        if (! $this->ok) {
            return [
                'ok' => false,
                'error_type' => $this->errorType ?? 'runtime',
                'message' => $this->errorMessage ?? 'Terjadi kesalahan saat menjalankan query.',
            ];
        }

        return [
            'ok' => true,
            'columns' => $this->columns,
            'rows' => $this->rows,
            'row_count' => $this->rowCount,
            'truncated' => $this->truncated,
            'execution_ms' => $this->executionMs,
        ];
    }
}
