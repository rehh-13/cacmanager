<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Database\Eloquent\Model;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
public function run(): void
{
    // 🔑 Force la réactivation du vrai event dispatcher.
    // Spatie\Permission utilise un NullDispatcher qui désactive
    // silencieusement tous les events Eloquent (et donc Spatie\ActivityLog).
    Model::setEventDispatcher(app('events'));

    $this->call([
        RolesPermissionsSeeder::class,
        SuperAdminSeeder::class,
    ]);
}
}
