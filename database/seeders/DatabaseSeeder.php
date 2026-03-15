<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $seeders = [
            RolesAndPermissionsSeeder::class,
            DemoSchoolModuleSeeder::class,
        ];

        if ((bool) env('SEED_MASS_DATA', false)) {
            $seeders[] = MassDataSeeder::class;
        }

        $this->call($seeders);
    }
}
