<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call(NasiyeSarifSeeder::class);

        // Demo account with a published password and a never-ending license: local machines only.
        if (! app()->environment('production')) {
            $this->call(LicenseSeeder::class);
        }
    }
}
