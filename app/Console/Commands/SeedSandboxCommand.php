<?php

namespace App\Console\Commands;

use App\Services\Sandbox\TokoKitaSandboxSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SeedSandboxCommand extends Command
{
    protected $signature = 'sandbox:seed
        {--connection=mysql_sandbox : Database connection name for the sandbox}
        {--if-missing : Skip seeding if all TokoKita tables already exist with data}';

    protected $description = 'Build and deterministically seed the TokoKita MySQL sandbox dataset';

    public function handle(TokoKitaSandboxSeeder $seeder): int
    {
        $connection = (string) $this->option('connection');

        if ((bool) $this->option('if-missing') && $this->isAlreadySeeded($connection)) {
            $this->info("TokoKita sandbox on [{$connection}] is already seeded; skipping.");

            return self::SUCCESS;
        }

        $this->info("Seeding TokoKita sandbox dataset on connection [{$connection}]...");

        $counts = $seeder->seed($connection);

        $rows = [];
        foreach ($counts as $table => $count) {
            $rows[] = [$table, $count];
        }

        $this->table(['Table', 'Rows'], $rows);
        $this->info('TokoKita sandbox seeded successfully.');

        return self::SUCCESS;
    }

    private function isAlreadySeeded(string $connection): bool
    {
        $schema = Schema::connection($connection);
        $requiredTables = ['categories', 'customers', 'products', 'orders', 'order_items', 'reviews'];

        foreach ($requiredTables as $table) {
            if (! $schema->hasTable($table)) {
                return false;
            }
        }

        return DB::connection($connection)->table('orders')->count() > 0;
    }
}
