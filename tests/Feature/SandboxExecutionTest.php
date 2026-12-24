<?php

namespace Tests\Feature;

use App\Contracts\SandboxExecutorInterface;
use App\Services\Sandbox\TokoKitaSandboxSeeder;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SandboxExecutionTest extends TestCase
{
    private static bool $sandboxSeeded = false;

    protected function setUp(): void
    {
        parent::setUp();

        if (! self::$sandboxSeeded) {
            app(TokoKitaSandboxSeeder::class)->seed('mysql_sandbox');
            self::$sandboxSeeded = true;
        }
    }

    public function test_executes_read_query_and_preserves_columns_for_empty_result(): void
    {
        $executor = app(SandboxExecutorInterface::class);

        $result = $executor->executeRead('SELECT id, name, slug FROM categories ORDER BY id ASC');
        $this->assertTrue($result->ok);
        $this->assertSame('read', $result->mode);
        $this->assertSame(['id', 'name', 'slug'], $result->columns);
        $this->assertSame(5, $result->rowCount);
        $this->assertFalse($result->truncated);

        $emptyResult = $executor->executeRead('SELECT id, name FROM categories WHERE id = 999999');
        $this->assertTrue($emptyResult->ok);
        $this->assertSame(['id', 'name'], $emptyResult->columns);
        $this->assertSame(0, $emptyResult->rowCount);
        $this->assertSame([], $emptyResult->rows);
    }

    public function test_truncates_rows_above_max_limit(): void
    {
        $executor = app(SandboxExecutorInterface::class);

        $result = $executor->executeRead('SELECT id, order_date FROM orders ORDER BY id ASC', maxRows: 5);

        $this->assertTrue($result->ok);
        $this->assertSame(5, $result->rowCount);
        $this->assertCount(5, $result->rows);
        $this->assertTrue($result->truncated);
    }

    public function test_dml_insert_update_delete_are_verified_inside_transaction_and_rolled_back(): void
    {
        $executor = app(SandboxExecutorInterface::class);
        $sandboxDb = DB::connection('mysql_sandbox');

        $beforeCategoryCount = $sandboxDb->table('categories')->count();
        $beforeProduct1Price = $sandboxDb->table('products')->where('id', 1)->value('price');
        $beforeReviewCount = $sandboxDb->table('reviews')->count();

        // INSERT + verify inside transaction
        $insertResult = $executor->executeDml(
            dmlSql: "INSERT INTO categories (name, slug) VALUES ('Olahraga', 'olahraga')",
            verificationSql: "SELECT name, slug FROM categories WHERE slug = 'olahraga'",
        );
        $this->assertTrue($insertResult->ok);
        $this->assertSame('dml', $insertResult->mode);
        $this->assertSame(1, $insertResult->affectedRows);
        $this->assertSame([['Olahraga', 'olahraga']], $insertResult->rows);

        // UPDATE + verify inside transaction
        $updateResult = $executor->executeDml(
            dmlSql: 'UPDATE products SET price = 999000 WHERE id = 1',
            verificationSql: 'SELECT id, price FROM products WHERE id = 1',
        );
        $this->assertTrue($updateResult->ok);
        $this->assertSame(1, $updateResult->affectedRows);
        $this->assertSame([[1, 999000]], $updateResult->rows);

        // DELETE + verify inside transaction
        $deleteResult = $executor->executeDml(
            dmlSql: 'DELETE FROM reviews WHERE id = 15',
            verificationSql: 'SELECT COUNT(*) AS total FROM reviews',
        );
        $this->assertTrue($deleteResult->ok);
        $this->assertSame(1, $deleteResult->affectedRows);
        $this->assertSame([[14]], $deleteResult->rows);

        // Confirm sandbox was completely rolled back!
        $this->assertSame($beforeCategoryCount, $sandboxDb->table('categories')->count());
        $this->assertSame($beforeProduct1Price, $sandboxDb->table('products')->where('id', 1)->value('price'));
        $this->assertSame($beforeReviewCount, $sandboxDb->table('reviews')->count());
    }

    public function test_explain_mode_returns_rows_and_deterministic_explain_plan(): void
    {
        $executor = app(SandboxExecutorInterface::class);

        $optimized = $executor->executeExplain(
            "SELECT id, customer_id, order_date, total_amount FROM orders WHERE order_date >= '2026-01-01' AND order_date < '2027-01-01'"
        );

        $this->assertTrue($optimized->ok);
        $this->assertSame('explain', $optimized->mode);
        $this->assertSame(4, $optimized->rowCount);
        $this->assertNotEmpty($optimized->explainRows);
        $this->assertSame('idx_orders_order_date', $optimized->explainRows[0]['key']);
        $this->assertSame('range', $optimized->explainRows[0]['type']);

        $unoptimized = $executor->executeExplain(
            'SELECT id, customer_id, order_date, total_amount FROM orders WHERE YEAR(order_date) = 2026'
        );

        $this->assertTrue($unoptimized->ok);
        $this->assertSame(4, $unoptimized->rowCount);
        $this->assertSame('ALL', $unoptimized->explainRows[0]['type']);
        $this->assertNull($unoptimized->explainRows[0]['key']);
    }

    public function test_syntax_and_runtime_errors_are_classified_cleanly(): void
    {
        $executor = app(SandboxExecutorInterface::class);

        $syntax = $executor->executeRead('SELECT * FORM products');
        $this->assertFalse($syntax->ok);
        $this->assertSame('syntax', $syntax->errorType);

        $missingTable = $executor->executeRead('SELECT * FROM tabel_tidak_ada');
        $this->assertFalse($missingTable->ok);
        $this->assertSame('runtime', $missingTable->errorType);

        $missingColumn = $executor->executeRead('SELECT kolom_tidak_ada FROM products');
        $this->assertFalse($missingColumn->ok);
        $this->assertSame('runtime', $missingColumn->errorType);
    }
}
