<?php

namespace App\Services\Sql;

use Illuminate\Support\Facades\DB;

class SchemaInspectorService
{
    /**
     * Whitelisted TokoKita sandbox tables in display order.
     *
     * @var list<string>
     */
    public const TOKOKITA_TABLES = [
        'categories',
        'customers',
        'products',
        'orders',
        'order_items',
        'reviews',
    ];

    public function __construct(
        private readonly string $connectionName = 'mysql_sandbox',
    ) {}

    /**
     * @return list<array{
     *     name: string,
     *     row_count: int,
     *     columns: list<array{name: string, type: string, nullable: bool, key: string}>
     * }>
     */
    public function inspect(): array
    {
        $connection = DB::connection($this->connectionName);
        $tables = [];

        foreach (self::TOKOKITA_TABLES as $table) {
            $rawColumns = $connection->select("SHOW COLUMNS FROM `{$table}`");
            $countRow = $connection->selectOne("SELECT COUNT(*) AS total FROM `{$table}`");

            $columns = [];
            foreach ($rawColumns as $col) {
                $key = (string) ($col->Key ?? '');
                $columns[] = [
                    'name' => (string) $col->Field,
                    'type' => (string) $col->Type,
                    'nullable' => strtoupper((string) ($col->Null ?? '')) === 'YES',
                    'key' => in_array($key, ['PRI', 'MUL', 'UNI'], true) ? $key : '',
                ];
            }

            $tables[] = [
                'name' => $table,
                'row_count' => (int) ($countRow->total ?? 0),
                'columns' => $columns,
            ];
        }

        return $tables;
    }
}
