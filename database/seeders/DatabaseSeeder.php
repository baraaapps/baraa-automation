<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            UserSeeder::class,
            TemplateSeeder::class,
            WorkflowSeeder::class,
            DemoDataSeeder::class,
        ]);

        // ============================================================
        // WORKER SEEDERS — register feature seeders below this line.
        // (Templates, demo workflows, demo store data, etc.)
        // ============================================================
    }
}
