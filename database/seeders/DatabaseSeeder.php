<?php

namespace Database\Seeders;

use App\Models\User;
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
    $this->call([
        ReferentielsSeeder::class,
        RolesPermissionsSeeder::class,
        UsersSeeder::class,
        PeriodesEquipesSeeder::class,
        AuditsBesoinsSeeder::class,
        EvidencesSeeder::class,
        ValidationsSeeder::class,
        ObservationsRapportsSeeder::class,
    ]);
}
}
