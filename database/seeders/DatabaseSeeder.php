<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);

        // En producción solo se crean los roles y la cuenta de super-admin.
        if (app()->isProduction()) {
            return;
        }

        $seeders = [
            DemoSchoolModuleSeeder::class,
            SchoolRolesSeeder::class,
            DemoDataSeeder::class,
        ];

        if ((bool) env('SEED_MASS_DATA', false)) {
            $seeders[] = MassDataSeeder::class;
        }

        $this->call($seeders);
    }
}
