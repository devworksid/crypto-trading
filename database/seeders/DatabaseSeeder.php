<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Essential system seeders
        $this->call(AdminUserSeeder::class);
        $this->call(PaymentMethodSeeder::class);

        // Demo / QA seeders are deliberately decoupled from default run.
        // To seed demo data for QA/local testing, run them explicitly:
        // php artisan db:seed --class=DemoDataSeeder
        // php artisan db:seed --class=FastTradeSeeder
    }
}
