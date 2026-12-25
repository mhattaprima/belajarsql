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

    /**
     * Foreign-key relationships in the TokoKita sandbox schema.
     *
     * Kept as an explicit map so schema inspection continues to work under
     * restricted sandbox credentials without information_schema privileges.
     *
     * @var array<string, string>
     */
    public const TOKOKITA_RELATIONS = [
        'products.category_id' => 'categories.id',
        'orders.customer_id' => 'customers.id',
        'order_items.order_id' => 'orders.id',
        'order_items.product_id' => 'products.id',
        'reviews.product_id' => 'products.id',
        'reviews.customer_id' => 'customers.id',
    ];

    public function __construct(
        private readonly string $connectionName = 'mysql_sandbox',
    ) {}

    /**
     * @return list<array{
     *     name: string,
     *     row_count: int,
     *     columns: list<array{name: string, type: string, nullable: bool, key: string, references: string|null}>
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
                $columnName = (string) $col->Field;
                $key = (string) ($col->Key ?? '');
                $columns[] = [
                    'name' => $columnName,
                    'type' => (string) $col->Type,
                    'nullable' => strtoupper((string) ($col->Null ?? '')) === 'YES',
                    'key' => in_array($key, ['PRI', 'MUL', 'UNI'], true) ? $key : '',
                    'references' => self::TOKOKITA_RELATIONS["{$table}.{$columnName}"] ?? null,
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
