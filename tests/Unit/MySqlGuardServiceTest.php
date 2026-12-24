<?php

namespace Tests\Unit;

use App\Services\Sql\MySqlGuardService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MySqlGuardServiceTest extends TestCase
{
    private MySqlGuardService $guard;

    protected function setUp(): void
    {
        parent::setUp();
        $this->guard = new MySqlGuardService;
    }

    #[DataProvider('allowedReadQueriesProvider')]
    public function test_allows_valid_read_queries(string $sql, string $expectedStatementType): void
    {
        $result = $this->guard->inspect($sql, 'read');

        $this->assertTrue($result->valid, $result->errorMessage ?? 'Expected query to be allowed.');
        $this->assertSame($expectedStatementType, $result->statementType);
        $this->assertNotNull($result->normalizedSql);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function allowedReadQueriesProvider(): array
    {
        return [
            'simple select' => ['SELECT id, name FROM products', 'SELECT'],
            'trailing semicolon' => ['SELECT * FROM products WHERE price > 100000;', 'SELECT'],
            'cte with' => ['WITH top_products AS (SELECT * FROM products LIMIT 5) SELECT * FROM top_products;', 'WITH'],
            'show tables' => ['SHOW TABLES', 'SHOW'],
            'show columns' => ['SHOW COLUMNS FROM orders', 'SHOW'],
            'show index' => ['SHOW INDEX FROM orders', 'SHOW'],
            'describe table' => ['DESCRIBE customers', 'DESCRIBE'],
            'desc table' => ['DESC reviews', 'DESC'],
            'explain select' => ["EXPLAIN SELECT * FROM orders WHERE order_date >= '2026-01-01'", 'EXPLAIN'],
            'comments stripped safely' => [
                "-- ambil data produk\n/* filter aktif */ SELECT name # nama\nFROM products WHERE is_active = 1; -- selesai",
                'SELECT',
            ],
            'string literal with semicolon and drop' => [
                "SELECT 'hello; DROP TABLE products; SLEEP(5)' AS pesan, name FROM products WHERE name <> \"ALTER TABLE; TRUNCATE\"",
                'SELECT',
            ],
            'escaped quotes inside string literal' => [
                "SELECT 'don\\'t; DROP TABLE users' AS note, 'it''s; SLEEP(10)' AS note2",
                'SELECT',
            ],
            'replace string function allowed' => [
                "SELECT REPLACE(name, 'Kopi', 'Coffee') AS nama FROM products",
                'SELECT',
            ],
        ];
    }

    #[DataProvider('blockedReadQueriesProvider')]
    public function test_blocks_dangerous_queries_in_read_mode(string $sql): void
    {
        $result = $this->guard->inspect($sql, 'read');

        $this->assertFalse($result->valid, "Expected query to be blocked: {$sql}");
        $this->assertNotNull($result->errorMessage);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function blockedReadQueriesProvider(): array
    {
        return [
            'empty query' => ['   '],
            'comment only' => ["-- hanya komentar\n/* kosong */"],
            'multi statement select' => ['SELECT 1; SELECT 2'],
            'multi statement drop' => ['SELECT * FROM products; DROP TABLE products'],
            'mysql conditional comment bypass' => ['SELECT /*!50000DROP*/ 1'],
            'mysql executable comment drop' => ['/*!50000 DROP TABLE products */'],
            'mysql optimizer hint comment' => ['SELECT /*+ MAX_EXECUTION_TIME(60000) */ * FROM products'],
            'unclosed block comment' => ['SELECT * FROM products /* unclosed'],
            'sleep function' => ['SELECT SLEEP(5)'],
            'benchmark function' => ["SELECT BENCHMARK(1000000, MD5('a'))"],
            'get_lock function' => ["SELECT GET_LOCK('abc', 5)"],
            'release_lock function' => ["SELECT RELEASE_LOCK('abc')"],
            'load_file function' => ["SELECT LOAD_FILE('/etc/passwd')"],
            'into outfile' => ["SELECT * FROM products INTO OUTFILE '/tmp/out.csv'"],
            'into dumpfile' => ["SELECT * FROM products INTO DUMPFILE '/tmp/out.bin'"],
            'drop table' => ['DROP TABLE products'],
            'alter table' => ['ALTER TABLE products ADD COLUMN x INT'],
            'truncate table' => ['TRUNCATE TABLE products'],
            'create table' => ['CREATE TABLE evil (id INT)'],
            'rename table' => ['RENAME TABLE products TO products_old'],
            'grant privileges' => ["GRANT ALL ON *.* TO 'root'@'%'"],
            'revoke privileges' => ["REVOKE ALL ON *.* FROM 'root'@'%'"],
            'set variable' => ['SET @a = 1'],
            'call procedure' => ['CALL sp_test()'],
            'prepare statement' => ["PREPARE stmt FROM 'SELECT 1'"],
            'execute statement' => ['EXECUTE stmt'],
            'use database' => ['USE belajarsql'],
            'lock tables' => ['LOCK TABLES products WRITE'],
            'unlock tables' => ['UNLOCK TABLES'],
            'handler open' => ['HANDLER products OPEN'],
            'information_schema' => ['SELECT * FROM information_schema.tables'],
            'information_schema backticked' => ['SELECT * FROM `information_schema`.`tables`'],
            'performance_schema' => ['SELECT * FROM performance_schema.threads'],
            'mysql system table' => ['SELECT * FROM mysql.user'],
            'mysql backticked' => ['SELECT * FROM `mysql`.`user`'],
            'sys schema' => ['SELECT * FROM sys.version'],
            'cross schema app db' => ['SELECT * FROM belajarsql.users'],
            'show databases' => ['SHOW DATABASES'],
            'show processlist' => ['SHOW PROCESSLIST'],
            'insert in read mode' => ["INSERT INTO categories (name, slug) VALUES ('A', 'a')"],
            'update in read mode' => ['UPDATE products SET price = 0'],
            'delete in read mode' => ['DELETE FROM products WHERE id = 1'],
            'explain delete in read mode' => ['EXPLAIN DELETE FROM products WHERE id = 1'],
        ];
    }

    public function test_explain_mode_allows_only_select_and_with(): void
    {
        $this->assertTrue($this->guard->inspect("SELECT * FROM orders WHERE order_date >= '2026-01-01'", 'explain')->valid);
        $this->assertTrue($this->guard->inspect('WITH o AS (SELECT * FROM orders) SELECT * FROM o', 'explain')->valid);

        $this->assertFalse($this->guard->inspect('EXPLAIN SELECT * FROM orders', 'explain')->valid);
        $this->assertFalse($this->guard->inspect('SHOW TABLES', 'explain')->valid);
        $this->assertFalse($this->guard->inspect('DESCRIBE orders', 'explain')->valid);
        $this->assertFalse($this->guard->inspect('DELETE FROM orders WHERE id = 1', 'explain')->valid);
    }

    public function test_dml_mode_allows_insert_update_delete_and_blocks_unsafe_statements(): void
    {
        $this->assertTrue($this->guard->inspect(
            "INSERT INTO categories (name, slug) VALUES ('Olahraga', 'olahraga');",
            'dml'
        )->valid);

        $this->assertTrue($this->guard->inspect(
            "UPDATE products SET price = price + 10000 WHERE category_id = 1 AND name <> 'DROP; TEST'",
            'dml'
        )->valid);

        $this->assertTrue($this->guard->inspect(
            'DELETE FROM reviews WHERE rating <= 2;',
            'dml'
        )->valid);

        $this->assertFalse($this->guard->inspect('SELECT * FROM products', 'dml')->valid);
        $this->assertFalse($this->guard->inspect('DROP TABLE products', 'dml')->valid);
        $this->assertFalse($this->guard->inspect('TRUNCATE TABLE products', 'dml')->valid);
        $this->assertFalse($this->guard->inspect('UPDATE products SET price = 1; DELETE FROM products', 'dml')->valid);
        $this->assertFalse($this->guard->inspect('UPDATE belajarsql.users SET name = "hacked"', 'dml')->valid);
        $this->assertFalse($this->guard->inspect('UPDATE products SET name = @@datadir WHERE id = 1', 'dml')->valid);
    }

    public function test_normalized_sql_removes_comments_and_trailing_semicolon(): void
    {
        $result = $this->guard->inspect("  /* header */\nSELECT name -- kolom\nFROM products;  ", 'read');

        $this->assertTrue($result->valid);
        $this->assertStringNotContainsString('header', (string) $result->normalizedSql);
        $this->assertStringNotContainsString('kolom', (string) $result->normalizedSql);
        $this->assertStringEndsNotWith(';', (string) $result->normalizedSql);
    }
}
