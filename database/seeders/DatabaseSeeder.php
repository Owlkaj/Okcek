<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seeder utama basis data Okcek untuk instalasi lokal maupun demo kampus.
     */
    public function run(): void
    {
        $this->call([
            OkcekDemoSeeder::class,
        ]);
    }
}
