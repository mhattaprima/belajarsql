<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SeedSandboxCommandTest extends TestCase
{
    public function test_sandbox_seed_with_if_missing_skips_when_already_seeded(): void
    {
        $this->artisan('sandbox:seed', ['--connection' => 'mysql_sandbox'])
            ->assertSuccessful();

        $this->artisan('sandbox:seed', [
            '--connection' => 'mysql_sandbox',
            '--if-missing' => true,
        ])
            ->expectsOutputToContain('already seeded; skipping')
            ->assertSuccessful();

        $this->assertSame(30, DB::connection('mysql_sandbox')->table('orders')->count());
    }

    public function test_sandbox_seed_with_if_missing_seeds_when_tables_are_absent(): void
    {
        $schema = Schema::connection('mysql_sandbox');
        $schema->disableForeignKeyConstraints();
        try {
            $schema->dropIfExists('reviews');
            $schema->dropIfExists('order_items');
            $schema->dropIfExists('orders');
        } finally {
            $schema->enableForeignKeyConstraints();
        }

        $this->artisan('sandbox:seed', [
            '--connection' => 'mysql_sandbox',
            '--if-missing' => true,
        ])
            ->expectsOutputToContain('TokoKita sandbox seeded successfully.')
            ->assertSuccessful();

        $this->assertSame(30, DB::connection('mysql_sandbox')->table('orders')->count());
    }
}
