<?php

namespace App\Console\Commands;

use App\Services\Sandbox\TokoKitaSandboxSeeder;
use Illuminate\Console\Command;

class SeedSandboxCommand extends Command
{
    protected $signature = 'sandbox:seed {--connection=mysql_sandbox : Database connection name for the sandbox}';

    protected $description = 'Build and deterministically seed the TokoKita MySQL sandbox dataset';

    public function handle(TokoKitaSandboxSeeder $seeder): int
    {
        $connection = (string) $this->option('connection');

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
}
